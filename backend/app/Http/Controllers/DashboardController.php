<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DoseCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function web(Request $request): Response
    {
        $user = $request->user();
        $patients = $user->isPatient()
            ? collect([$user])
            : $user->patients()->orderBy('users.name')->get();

        return response()->view('dashboard', compact('patients'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request, User $patient, DoseCalendar $calendar): JsonResponse
    {
        $today = $calendar->today();

        if ($request->query('through') === 'today') {
            $request->merge(['through' => $today->toDateString()]);
        }

        $validated = $request->validate([
            'page' => 'bail|sometimes|integer|min:1|max:1000000',
            'through' => 'bail|sometimes|string|date_format:Y-m-d|after_or_equal:1900-01-07|before_or_equal:'.$today->toDateString(),
        ]);

        // generate missing doses and read the journal in the same transaction.
        return DB::transaction(function () use ($patient, $calendar, $validated, $today) {
            $medications = $patient->activeMedications()->get();

            foreach ($medications as $medication) {
                foreach ($medication->schedules as $schedule) {
                    $calendar->extend($medication, $schedule);
                }
            }

            $week = [];

            if (isset($validated['through'])) {
                $end = CarbonImmutable::parse($validated['through'], $today->timezone);
                $week = $this->weeklyDoses($patient, $end);
            }

            $date = $today->toDateString();
            $todayDoses = $patient->doseLogs()->where('due_date', $date)
                ->orderBy('due_time')->orderBy('id')->get();
            $upcoming = $patient->doseLogs()->where('due_date', '>', $date)
                ->orderBy('due_date')->orderBy('due_time')->limit(10)->get();
            $history = $patient->doseLogs()
                ->where(fn ($query) => $query->where('due_date', '<', $date)->orWhereNot('status', 'pending'))
                ->orderByDesc('due_date')->orderByDesc('due_time')->orderByDesc('id')
                ->simplePaginate(20);

            return response()->json([
                'date' => $date,
                'timezone' => config('app.journal_timezone'),
                'medications' => $medications,
                'week' => $week,
                'today' => $todayDoses,
                'upcoming' => $upcoming,
                'history' => $history,
            ])->header('Cache-Control', 'private, no-store');
        });
    }

    private function weeklyDoses(User $patient, CarbonImmutable $end): array
    {
        $start = $end->subDays(6);
        $dosesByDate = $patient->doseLogs()
            ->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('due_time')->orderBy('id')->get()->groupBy('due_date');
        $week = [];

        // include empty days so the weekly view always contains seven days.
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $week[] = ['date' => $date, 'doses' => $dosesByDate->get($date, [])];
        }

        return $week;
    }
}
