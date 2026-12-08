<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use App\Models\Medication;
use App\Models\User;
use App\Services\DoseCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MedicationController extends Controller
{
    public function index(User $patient): JsonResponse
    {
        $medications = $patient->activeMedications()->get();

        return response()->json($medications)->header('Cache-Control', 'private, no-store');
    }

    public function show(User $patient, Medication $medication): JsonResponse
    {
        $medication = $patient->activeMedications()->findOrFail($medication->id);

        return response()->json($medication)->header('Cache-Control', 'private, no-store');
    }

    public function plan(User $patient): Response
    {
        return response()->view('journal.medication-plan', [
            'patient' => $patient,
            'medications' => $patient->activeMedications()->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, User $patient): JsonResponse
    {
        $validated = $this->validateMedication($request);
        $medication = $patient->medications()->create($validated);

        return response()->json($medication, 201);
    }

    public function update(
        Request $request,
        User $patient,
        Medication $medication,
        DoseCalendar $calendar
    ): Response {
        $validated = $this->validateMedication($request);

        DB::transaction(function () use ($medication, $validated, $calendar, $patient) {
            abort_unless($medication->refresh()->is_active, 404);

            // keep past doses intact when changing the active plan.
            foreach ($medication->schedules()->where('is_active', true)->get() as $schedule) {
                $calendar->extend($medication, $schedule);
                $schedule->doseLogs()
                    ->where('status', 'pending')
                    ->where('due_date', '>=', $calendar->today()->toDateString())
                    ->update(['medication_name' => $validated['name'], 'dosage' => $validated['dosage']]);
            }
            $medication->update($validated);

            if ($medication->wasChanged(array_keys($validated))) {
                JournalAlert::deliver(
                    $patient,
                    $patient->id,
                    (string) Str::uuid(),
                    'plan',
                    'Medication updated',
                    'Your caregiver updated the record for '.$medication->name.'.'
                );
            }
        });

        return response()->noContent();
    }

    public function destroy(
        User $patient,
        Medication $medication,
        DoseCalendar $calendar
    ): Response {
        DB::transaction(function () use ($medication, $calendar, $patient) {
            abort_unless($medication->refresh()->is_active, 404);

            // keep past doses intact when changing the active plan.
            foreach ($medication->schedules()->where('is_active', true)->get() as $schedule) {
                $calendar->extend($medication, $schedule);
                $calendar->clearUpcoming($schedule);
                $schedule->update(['is_active' => false]);
            }
            $medication->update(['is_active' => false]);

            JournalAlert::deliver(
                $patient,
                $patient->id,
                'medication-removed-'.$medication->id,
                'plan',
                'Medication removed',
                'Your caregiver removed '.$medication->name.' from your active plan.'
            );
        });

        return response()->noContent();
    }

    private function validateMedication(Request $request): array
    {
        return $request->validate([
            'name' => 'bail|required|string|max:255',
            'dosage' => 'bail|required|string|max:100',
            'frequency' => 'bail|required|string|max:100',
            'notes' => 'bail|nullable|string|max:2000',
        ]);
    }
}
