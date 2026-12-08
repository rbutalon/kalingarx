<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DoseCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __invoke(Request $request, DoseCalendar $calendar): JsonResponse
    {
        $patient = $request->user();
        abort_unless($patient->isPatient(), 403);

        $validated = $request->validate(['month' => ['bail', 'required', 'string', 'date_format:Y-m']]);
        $today = $calendar->today();
        $start = CarbonImmutable::parse($validated['month'].'-01', $today->timezone);
        $end = $start->endOfMonth();
        $entries = $patient->doseLogs()
            ->whereBetween('due_date', [$start->toDateString(), $end->min($today)->toDateString()])
            ->get(['due_date', 'due_time', 'medication_name', 'dosage', 'status'])->toArray();

        // future dates are projected without creating dose records.
        if ($end->gt($today)) {
            $from = $start->max($today->addDay());
            $entries = array_merge($entries, $this->futureEntries($patient, $calendar, $from, $end));
        }

        $entries = collect($entries)->sortBy(['due_date', 'due_time', 'medication_name'])->values();

        return response()->json($entries)->header('Cache-Control', 'private, no-store');
    }

    private function futureEntries(
        User $patient,
        DoseCalendar $calendar,
        CarbonImmutable $from,
        CarbonImmutable $end
    ): array {
        $entries = [];

        foreach ($patient->activeMedications()->get() as $medication) {
            foreach ($medication->schedules as $schedule) {
                foreach ($calendar->dates($schedule, $from, $end) as $day) {
                    $entries[] = [
                        'due_date' => $day->toDateString(),
                        'due_time' => $schedule->scheduled_time,
                        'medication_name' => $medication->name,
                        'dosage' => $medication->dosage,
                        'status' => 'pending',
                    ];
                }
            }
        }

        return $entries;
    }
}
