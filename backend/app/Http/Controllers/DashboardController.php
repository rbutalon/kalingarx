<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DoseCalendar;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(User $patient, DoseCalendar $calendar)
    {
        return DB::transaction(function () use ($patient, $calendar) {
            $medications = $patient->medications()->where('is_active', true)->orderBy('name')
                ->with(['schedules' => fn ($query) => $query->where('is_active', true)->orderBy('scheduled_time')])->get();
            foreach ($medications as $medication) {
                foreach ($medication->schedules as $schedule) {
                    $calendar->extend($medication, $schedule);
                }
            }
            $today = $calendar->today()->toDateString();

            return response()->json([
                'date' => $today, 'timezone' => config('app.journal_timezone'), 'medications' => $medications,
                'today' => $patient->doseLogs()->where('due_date', $today)->orderBy('due_time')->orderBy('id')->get(),
                'upcoming' => $patient->doseLogs()->where('due_date', '>', $today)->orderBy('due_date')->orderBy('due_time')->limit(10)->get(),
                'history' => $patient->doseLogs()->where(fn ($query) => $query->where('due_date', '<', $today)->orWhereNot('status', 'pending'))
                    ->orderByDesc('due_date')->orderByDesc('due_time')->orderByDesc('id')->simplePaginate(20),
            ])->header('Cache-Control', 'private, no-store');
        });
    }
}
