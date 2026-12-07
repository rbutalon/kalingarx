<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use App\Models\Medication;
use App\Models\MedicationSchedule;
use App\Models\User;
use App\Services\DoseCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MedicationScheduleController extends Controller
{
    private function fields(Request $request): array
    {
        return $request->validate(['scheduled_time' => 'required|date_format:H:i', 'days_of_week' => 'present|array|max:7',
            'days_of_week.*' => 'distinct|in:mon,tue,wed,thu,fri,sat,sun', 'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'present|nullable|date_format:Y-m-d|after_or_equal:start_date']);
    }

    public function store(Request $request, User $patient, Medication $medication, DoseCalendar $calendar)
    {
        $data = $this->fields($request);
        $request->validate(['start_date' => 'after_or_equal:'.$calendar->today()->toDateString()]);

        return DB::transaction(function () use ($medication, $data, $calendar, $patient) {
            abort_unless($medication->refresh()->is_active, 404);
            $schedule = $medication->schedules()->create($data);
            $calendar->extend($medication, $schedule);
            JournalAlert::deliver($patient, $patient->id, 'schedule-added-'.$schedule->id, 'plan',
                'Schedule added', 'Your caregiver added a dose time for '.$medication->name.'.');

            return response()->json($schedule, 201);
        });
    }

    public function update(Request $request, User $patient, Medication $medication, MedicationSchedule $schedule, DoseCalendar $calendar)
    {
        $data = $this->fields($request);
        DB::transaction(function () use ($medication, $schedule, $data, $calendar, $patient) {
            abort_unless($schedule->refresh()->is_active, 404);
            if (! $schedule->fill($data)->isDirty()) {
                return;
            }
            $schedule->refresh();
            $calendar->extend($medication, $schedule);
            $calendar->clearUpcoming($schedule);
            $schedule->update($data);
            $calendar->extend($medication, $schedule);
            JournalAlert::deliver($patient, $patient->id, (string) Str::uuid(), 'plan',
                'Schedule updated', 'Your caregiver changed the schedule for '.$medication->name.'.');
        });

        return response()->noContent();
    }

    public function destroy(User $patient, Medication $medication, MedicationSchedule $schedule, DoseCalendar $calendar)
    {
        DB::transaction(function () use ($medication, $schedule, $calendar, $patient) {
            abort_unless($schedule->refresh()->is_active, 404);
            $calendar->extend($medication, $schedule);
            $calendar->clearUpcoming($schedule);
            $schedule->update(['is_active' => false]);
            JournalAlert::deliver($patient, $patient->id, 'schedule-removed-'.$schedule->id, 'plan',
                'Schedule removed', 'Your caregiver removed a dose time for '.$medication->name.'.');
        });

        return response()->noContent();
    }
}
