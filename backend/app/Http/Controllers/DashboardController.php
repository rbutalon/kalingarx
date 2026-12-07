<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DoseCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function web(Request $request)
    {
        $user = $request->user();
        $patients = $user->isPatient() ? collect([$user]) : $user->patients()->orderBy('users.name')->get();

        return response()->view('dashboard', compact('patients'))->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request, User $patient, DoseCalendar $calendar)
    {
        $today = $calendar->today();
        if ($request->query('through') === 'today') {
            $request->merge(['through' => $today->toDateString()]);
        }
        $data = $request->validate([
            'page' => 'sometimes|integer|min:1|max:1000000',
            'through' => 'sometimes|date_format:Y-m-d|after_or_equal:1900-01-07|before_or_equal:'.$today->toDateString(),
        ]);

        return DB::transaction(function () use ($patient, $calendar, $data, $today) {
            $medications = $patient->activeMedications()->get();
            foreach ($medications as $medication) {
                foreach ($medication->schedules as $schedule) {
                    $calendar->extend($medication, $schedule);
                }
            }
            $week = [];
            if (isset($data['through'])) {
                $end = $today->parse($data['through'], $today->timezone);
                $start = $end->subDays(6);
                $rows = $patient->doseLogs()->whereBetween('due_date', [$start->toDateString(), $end->toDateString()])
                    ->orderBy('due_time')->orderBy('id')->get()->groupBy('due_date');
                for ($day = $start; $day->lte($end); $day = $day->addDay()) {
                    $date = $day->toDateString();
                    $week[] = ['date' => $date, 'doses' => $rows->get($date, [])];
                }
            }
            $today = $today->toDateString();

            return response()->json([
                'date' => $today, 'timezone' => config('app.journal_timezone'), 'medications' => $medications,
                'week' => $week,
                'today' => $patient->doseLogs()->where('due_date', $today)->orderBy('due_time')->orderBy('id')->get(),
                'upcoming' => $patient->doseLogs()->where('due_date', '>', $today)->orderBy('due_date')->orderBy('due_time')->limit(10)->get(),
                'history' => $patient->doseLogs()->where(fn ($query) => $query->where('due_date', '<', $today)->orWhereNot('status', 'pending'))
                    ->orderByDesc('due_date')->orderByDesc('due_time')->orderByDesc('id')->simplePaginate(20),
            ])->header('Cache-Control', 'private, no-store');
        });
    }
}
