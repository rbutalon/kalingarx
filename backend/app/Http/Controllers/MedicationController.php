<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use App\Models\User;
use App\Services\DoseCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MedicationController extends Controller
{
    private function fields(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:255', 'dosage' => 'required|string|max:100',
            'frequency' => 'required|string|max:100', 'notes' => 'nullable|string|max:2000']);
    }

    public function store(Request $request, User $patient)
    {
        return response()->json($patient->medications()->create($this->fields($request)), 201);
    }

    public function update(Request $request, User $patient, Medication $medication, DoseCalendar $calendar)
    {
        $data = $this->fields($request);
        DB::transaction(function () use ($medication, $data, $calendar) {
            abort_unless($medication->refresh()->is_active, 404);
            foreach ($medication->schedules()->where('is_active', true)->get() as $schedule) {
                $calendar->extend($medication, $schedule);
                $schedule->doseLogs()->where('status', 'pending')->where('due_date', '>=', $calendar->today()->toDateString())
                    ->update(['medication_name' => $data['name'], 'dosage' => $data['dosage']]);
            }
            $medication->update($data);
        });

        return response()->noContent();
    }

    public function destroy(User $patient, Medication $medication, DoseCalendar $calendar)
    {
        DB::transaction(function () use ($medication, $calendar) {
            foreach ($medication->schedules()->where('is_active', true)->get() as $schedule) {
                $calendar->extend($medication, $schedule);
                $calendar->clearUpcoming($schedule);
                $schedule->update(['is_active' => false]);
            }
            $medication->update(['is_active' => false]);
        });

        return response()->noContent();
    }
}
