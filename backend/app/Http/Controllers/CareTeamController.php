<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CareTeamController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $members = $user->isPatient() ? $user->caregivers() : $user->patients();

        return $members->orderBy('users.name')->get(['users.id', 'users.name', 'users.email'])->makeHidden('pivot');
    }

    public function store(Request $request)
    {
        $patient = $request->user();
        abort_unless($patient->isPatient(), 403);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $caregiver = User::where('role', 'caregiver')->where('email', strtolower($data['email']))->first();
        if (! $caregiver) {
            throw ValidationException::withMessages(['email' => 'Enter the email of a registered family caregiver.']);
        }
        $patient->caregivers()->syncWithoutDetaching([$caregiver->id]);

        return response()->noContent();
    }

    public function destroy(Request $request, int $caregiver)
    {
        abort_unless($request->user()->isPatient(), 403);
        $request->user()->caregivers()->detach($caregiver);

        return response()->noContent();
    }
}
