<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CareTeamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $members = $user->isPatient() ? $user->caregivers() : $user->patients();

        return $members->orderBy('users.name')->get(['users.id', 'users.name', 'users.email'])->makeHidden('pivot');
    }

    public function destroy(Request $request, int $member)
    {
        $user = $request->user();
        $patient = $user->isPatient() ? $user : $user->patients()->findOrFail($member);
        $caregiver = $user->isPatient() ? $member : $user->id;
        DB::transaction(function () use ($patient, $caregiver) {
            $patient->caregivers()->detach($caregiver);
            JournalAlert::where('patient_id', $patient->id)->where('recipient_id', $caregiver)->delete();
        });

        return response()->noContent();
    }
}
