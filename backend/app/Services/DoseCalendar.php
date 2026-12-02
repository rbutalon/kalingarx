<?php

namespace App\Services;

use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MedicationSchedule;
use Carbon\CarbonImmutable;

class DoseCalendar
{
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::today(config('app.journal_timezone'));
    }

    // Call inside the same transaction as the schedule read or change.
    public function extend(Medication $medication, MedicationSchedule $schedule): void
    {
        $today = $this->today();
        $start = $today->parse($schedule->start_date, $today->timezone);
        $last = $start->max($today)->addWeek();
        if ($schedule->end_date) {
            $last = $last->min($today->parse($schedule->end_date, $today->timezone));
        }
        if ($schedule->generated_until) {
            $start = $start->max($today->parse($schedule->generated_until, $today->timezone)->addDay());
        }
        if ($start->gt($last)) {
            return;
        }
        $rows = [];
        $now = now();
        for ($day = $start; $day->lte($last); $day = $day->addDay()) {
            if ($schedule->days_of_week && ! in_array(strtolower($day->format('D')), $schedule->days_of_week, true)) {
                continue;
            }
            $rows[] = [
                'schedule_id' => $schedule->id, 'patient_id' => $medication->patient_id,
                'due_date' => $day->toDateString(), 'due_time' => $schedule->scheduled_time,
                'medication_name' => $medication->name, 'dosage' => $medication->dosage,
                'status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
            ];
            if (count($rows) === 80) {
                DoseLog::insertOrIgnore($rows);
                $rows = [];
            }
        }
        if ($rows) {
            DoseLog::insertOrIgnore($rows);
        }
        $schedule->update(['generated_until' => $last->toDateString()]);
    }

    public function clearUpcoming(MedicationSchedule $schedule): void
    {
        $schedule->doseLogs()->where('status', 'pending')->where('due_date', '>=', $this->today()->toDateString())->delete();
        $schedule->update(['generated_until' => $this->today()->subDay()->toDateString()]);
    }
}
