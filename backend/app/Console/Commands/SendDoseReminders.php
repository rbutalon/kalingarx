<?php

namespace App\Console\Commands;

use App\Models\DoseLog;
use App\Models\JournalAlert;
use App\Models\MedicationSchedule;
use App\Models\User;
use App\Services\DoseCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendDoseReminders extends Command
{
    protected $signature = 'journal:remind';
    protected $description = 'Notify patients of scheduled doses that are due';

    public function handle(DoseCalendar $calendar): int
    {
        $now = CarbonImmutable::now(config('app.journal_timezone'));
        $today = $now->toDateString();
        MedicationSchedule::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $today))
            ->where(fn ($q) => $q->whereNull('generated_until')->orWhere('generated_until', '<', $today))
            ->eachById(function ($schedule) use ($calendar) {
                DB::transaction(function () use ($schedule, $calendar) {
                    if ($schedule->refresh()->is_active) {
                        $calendar->extend($schedule->medication, $schedule);
                    }
                }, 3);
            });

        $from = $now->subMinutes(max(User::REMINDER_WINDOWS));
        DoseLog::where('status', 'pending')->whereBetween('due_date', [$from->toDateString(), $today])
            ->where(fn ($q) => $q->where('due_date', '>', $from->toDateString())->orWhere('due_time', '>=', $from->format('H:i')))
            ->where(fn ($q) => $q->where('due_date', '<', $today)->orWhere('due_time', '<', $now->format('H:i').':59'))
            ->with('patient')->eachById(function ($dose) use ($now) {
                $due = CarbonImmutable::parse($dose->due_date.' '.$dose->due_time, $now->timezone);
                if ($due->lt($now->startOfMinute()->subMinutes($dose->patient->reminder_window))) {
                    return;
                }
                $time = $due->format('M j, g:i A');
                JournalAlert::deliver($dose->patient, $dose->patient_id, 'due-'.$dose->id, 'reminder',
                    'Scheduled dose reminder', $dose->medication_name.' is scheduled for '.$time.'. Check your schedule to record its status.');
            });

        return self::SUCCESS;
    }
}
