<?php

namespace App\Http\Controllers;

use App\Services\DoseCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function __invoke(Request $request, DoseCalendar $calendar)
    {
        $patient = $request->user();
        abort_unless($patient->isPatient(), 403);
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];
        $today = $calendar->today();
        $start = CarbonImmutable::parse($month.'-01', $today->timezone);
        $end = $start->endOfMonth();
        $entries = $patient->doseLogs()
            ->whereBetween('due_date', [$start->toDateString(), $end->min($today)->toDateString()])
            ->get(['due_date', 'due_time', 'medication_name', 'dosage', 'status'])->toArray();

        if ($end->gt($today)) {
            $medications = $patient->activeMedications()->get();
            foreach ($medications as $medication) {
                foreach ($medication->schedules as $schedule) {
                    foreach ($calendar->dates($schedule, $start->max($today->addDay()), $end) as $day) {
                        $entries[] = [
                            'due_date' => $day->toDateString(), 'due_time' => $schedule->scheduled_time,
                            'medication_name' => $medication->name, 'dosage' => $medication->dosage, 'status' => 'pending',
                        ];
                    }
                }
            }
        }

        return response()->json(collect($entries)->sortBy(['due_date', 'due_time','medication_name'])->values())
            ->header('Cache-Control', 'private, no-store');
    }
}
