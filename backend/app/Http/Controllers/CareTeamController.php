<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CareTeamController extends Controller
{
    public function index(Request $request): Collection
    {
        $user = $request->user();
        $members = $user->isPatient() ? $user->caregivers() : $user->patients();

        return $members->orderBy('users.name')->get(['users.id', 'users.name', 'users.email'])->makeHidden('pivot');
    }

    public function destroy(Request $request, int $member): Response
    {
        $user = $request->user();
        $patient = $user->isPatient() ? $user : $user->patients()->findOrFail($member);
        $caregiverId = $user->isPatient() ? $member : $user->id;

        DB::transaction(function () use ($patient, $caregiverId) {
            $patient->caregivers()->detach($caregiverId);
            // remove access and its notifications together.
            JournalAlert::where('patient_id', $patient->id)
                ->where('recipient_id', $caregiverId)->delete();
        });

        return response()->noContent();
    }
}
