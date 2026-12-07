<?php

namespace App\Http\Controllers;

use App\Models\CareRequest;
use App\Models\JournalAlert;
use App\Models\User;
use App\Notifications\CareRequestReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CareRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $patient = $user->isPatient();
        $rows = CareRequest::where($patient ? 'patient_id' : 'caregiver_id', $user->id)
            ->with($patient ? 'caregiver:id,name' : 'patient:id,name')->latest('id')->get();

        return response()->json([
            'verified' => $user->hasVerifiedEmail(),
            'requests' => $rows->map(fn ($row) => [
                'id' => $row->id,
                'incoming' => $row->isIncomingFor($user),
                'name' => $patient ? $row->caregiver->name : ($row->from_patient ? $row->patient->name : $row->patient_email),
            ]),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function search(Request $request)
    {
        $patient = $request->user();
        abort_unless($patient->isPatient(), 403);
        $prefix = strtolower($request->validate(['q' => 'required|string|min:3|max:254'])['q']);
        $users = User::where('role', 'caregiver')->whereNotNull('email_verified_at')
            ->whereRaw('substr(lower(email), 1, length(?)) = ?', [$prefix, $prefix])
            ->whereNotIn('id', $patient->caregivers()->select('users.id'))
            ->orderBy('email')->limit(5)->get(['id', 'name', 'email']);

        return response()->json($users->map(function ($user) {
            [$name, $domain] = explode('@', $user->email, 2);
            return ['id' => $user->id, 'name' => $user->name, 'email_hint' => mb_substr($name, 0, 2).'•••@'.$domain];
        }))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->isPatient()) {
            $data = $request->validate([
                'caregiver_id' => 'required_without:email|integer', 'email' => 'required_without:caregiver_id|email|max:255',
            ]);
            $query = User::where('role', 'caregiver')->whereNotNull('email_verified_at');
            $caregiver = isset($data['caregiver_id']) ? $query->find($data['caregiver_id']) : $query->where('email', strtolower($data['email']))->first();
            if (! $caregiver) {
                throw ValidationException::withMessages(['email' => 'Choose a caregiver with a verified email address.']);
            }
            $patient = $user;
            $email = $patient->email;
        } else {
            abort_unless($user->hasVerifiedEmail(), 403, 'Verify your caregiver email first.');
            $email = strtolower($request->validate(['email' => 'required|email|max:255'])['email']);
            $patient = User::where('role', 'patient')->where('email', $email)->first();
            $caregiver = $user;
        }

        DB::transaction(function () use ($caregiver, $patient, $email, $user) {
            if ($patient && $patient->caregivers()->whereKey($caregiver->id)->exists()) {
                return;
            }
            $row = CareRequest::firstOrCreate(['caregiver_id' => $caregiver->id, 'patient_email' => $email],
                ['patient_id' => $patient?->id, 'from_patient' => $user->isPatient()]);
            $new = $row->wasRecentlyCreated;
            if (! $row->patient_id && $patient) {
                $row->update(['patient_id' => $patient->id]);
                $new = true;
            }
            if ($new) {
                $recipient = $row->from_patient ? $caregiver : $patient;
                if ($recipient?->email_alerts) {
                    $recipient->notify(new CareRequestReceived($row->id));
                }
            }
        }, 3);

        return response()->noContent(202);
    }

    public function accept(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $row = CareRequest::lockForUpdate()->findOrFail($id);
            abort_unless($row->isIncomingFor($request->user()), 403);
            $caregiver = $row->caregiver;
            abort_unless($caregiver->hasVerifiedEmail(), 409, 'The caregiver needs to verify their email.');
            $patient = $row->patient;
            $patient->caregivers()->syncWithoutDetaching([$caregiver->id]);
            JournalAlert::deliver($caregiver, $patient->id, 'access-'.$row->id, 'access',
                'Care team connected', 'You can now open the journal for '.$patient->name.'.');
            $row->delete();
        }, 3);

        return response()->noContent();
    }

    public function dismiss(Request $request, int $id)
    {
        $removed = CareRequest::whereKey($id)->where($request->user()->isPatient() ? 'patient_id' : 'caregiver_id', $request->user()->id)->delete();
        abort_unless($removed, 404);

        return response()->noContent();
    }
}
