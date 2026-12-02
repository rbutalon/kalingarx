<?php

namespace App\Http\Controllers;

use App\Models\MedicationSchedule;
use App\Models\Medication;
use Illuminate\Http\Request;

class MedicationScheduleController extends Controller
{
    public function store(Request $request, Medication $medication)
    {
        $this->authorize('update', $medication);

        $validated = $request->validate([
            'scheduled_time' => 'required|date_format:H:i',
            'days_of_week' => 'nullable|array',
            'days_of_week.*' => 'in:mon,tue,wed,thu,fri,sat,sun',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $schedule = $medication->schedules()->create($validated);

        return back()->with('success', 'Schedule added.');
    }

    public function destroy(MedicationSchedule $schedule)
    {
        $this->authorize('update', $schedule->medication);
        $schedule->delete();

        return back()->with('success', 'Schedule removed.');
    }
}