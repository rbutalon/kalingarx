<?php

namespace App\Http\Controllers;

use App\Models\DoseLog;
use Illuminate\Http\Request;

class DoseLogController extends Controller
{
    public function index(Request $request)
    {
        $patientId = $request->user()->isPatient() ? $request->user()->id : $request->query('patient_id');

        $logs = DoseLog::with('schedule.medication')
            ->where('patient_id', $patientId)
            ->orderByDesc('due_date')
            ->paginate(20);

        return view('dose-logs.index', compact('logs'));
    }

    public function markTaken(Request $request, DoseLog $doseLog)
    {
        $this->authorize('update', $doseLog);
        $doseLog->markAsTaken($request->user());

        return back()->with('success', 'Dose marked as taken.');
    }

    public function markMissed(Request $request, DoseLog $doseLog)
    {
        $this->authorize('update', $doseLog);
        $doseLog->markAsMissed($request->user());

        return back()->with('success', 'Dose marked as missed.');
    }
}