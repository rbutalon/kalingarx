<?php

namespace App\Http\Controllers;
use App\Models\DoseLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // if caregiver, let them pick/default to a managed patient; if patient, it's themself
        $patientId = $user->isPatient() ? $user->id : $request->query('patient_id', $user->patients->first()?->id);

        $today = now()->toDateString();

        $todaysDoses = DoseLog::with('schedule.medication')
            ->where('patient_id', $patientId)
            ->whereDate('due_date', $today)
            ->orderBy('due_time')
            ->get();

        $counts = [
            'taken' => $todaysDoses->where('status', 'taken')->count(),
            'missed' => $todaysDoses->where('status', 'missed')->count(),
            'pending' => $todaysDoses->where('status', 'pending')->count(),
        ];

        $upcoming = DoseLog::with('schedule.medication')
            ->where('patient_id', $patientId)
            ->where('due_date', '>', $today)
            ->orderBy('due_date')->orderBy('due_time')
            ->limit(5)
            ->get();

        return view('dashboard', compact('todaysDoses', 'counts', 'upcoming', 'patientId'));
    }
}
