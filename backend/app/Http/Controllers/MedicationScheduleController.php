<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use App\Models\Medication;
use App\Models\MedicationSchedule;
use App\Models\User;
use App\Services\DoseCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MedicationScheduleController extends Controller
{
    public function store(
        Request $request,
        User $patient,
        Medication $medication,
        DoseCalendar $calendar
    ): JsonResponse {
        $validated = $this->validateSchedule($request);
        $request->validate(['start_date' => 'after_or_equal:'.$calendar->today()->toDateString()]);

        return DB::transaction(function () use ($medication, $validated, $calendar, $patient) {
            abort_unless($medication->refresh()->is_active, 404);
            $schedule = $medication->schedules()->create($validated);
            $calendar->extend($medication, $schedule);

            JournalAlert::deliver(
                $patient,
                $patient->id,
                'schedule-added-'.$schedule->id,
                'plan',
                'Schedule added',
                'Your caregiver added a dose time for '.$medication->name.'.'
            );

            return response()->json($schedule, 201);
        });
    }

    public function update(
        Request $request,
        User $patient,
        Medication $medication,
        MedicationSchedule $schedule,
        DoseCalendar $calendar
    ): Response {
        $validated = $this->validateSchedule($request);

        DB::transaction(function () use ($medication, $schedule, $validated, $calendar, $patient) {
            abort_unless($schedule->refresh()->is_active, 404);

            if (! $schedule->fill($validated)->isDirty()) {
                return;
            }
            // save elapsed doses before replacing pending dates.
            $schedule->refresh();
            $calendar->extend($medication, $schedule);
            $calendar->clearUpcoming($schedule);
            $schedule->update($validated);
            $calendar->extend($medication, $schedule);

            JournalAlert::deliver(
                $patient,
                $patient->id,
                (string) Str::uuid(),
                'plan',
                'Schedule updated',
                'Your caregiver changed the schedule for '.$medication->name.'.'
            );
        });

        return response()->noContent();
    }

    public function destroy(
        User $patient,
        Medication $medication,
        MedicationSchedule $schedule,
        DoseCalendar $calendar
    ): Response {
        DB::transaction(function () use ($medication, $schedule, $calendar, $patient) {
            abort_unless($schedule->refresh()->is_active, 404);
            $calendar->extend($medication, $schedule);
            $calendar->clearUpcoming($schedule);
            $schedule->update(['is_active' => false]);

            JournalAlert::deliver(
                $patient,
                $patient->id,
                'schedule-removed-'.$schedule->id,
                'plan',
                'Schedule removed',
                'Your caregiver removed a dose time for '.$medication->name.'.'
            );
        });

        return response()->noContent();
    }

    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'scheduled_time' => 'bail|required|string|date_format:H:i',
            'days_of_week' => 'bail|present|array|list|max:7',
            'days_of_week.*' => 'bail|required|string|distinct|in:mon,tue,wed,thu,fri,sat,sun',
            'start_date' => 'bail|required|string|date_format:Y-m-d',
            'end_date' => 'bail|present|nullable|string|date_format:Y-m-d|after_or_equal:start_date',
        ]);
    }
}
