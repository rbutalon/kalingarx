<?php

namespace App\Http\Controllers;

use App\Models\CareRequest;
use App\Models\JournalAlert;
use App\Models\User;
use App\Notifications\CareRequestReceived;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CareRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isPatient = $user->isPatient();
        $requests = CareRequest::where($isPatient ? 'patient_id' : 'caregiver_id', $user->id)
            ->with($isPatient ? 'caregiver:id,name' : 'patient:id,name')
            ->latest('id')->get();

        $entries = $requests->map(function (CareRequest $careRequest) use ($user, $isPatient) {
            // outgoing caregiver requests only reveal the email they entered.
            $name = $careRequest->patient_email;

            if ($isPatient) {
                $name = $careRequest->caregiver->name;
            } elseif ($careRequest->from_patient) {
                $name = $careRequest->patient->name;
            }

            return [
                'id' => $careRequest->id,
                'unmatched' => ! $isPatient && $careRequest->patient_id === null,
                'incoming' => $careRequest->isIncomingFor($user),
                'name' => $name,
            ];
        });

        return response()->json([
            'verified' => $user->hasVerifiedEmail(),
            'requests' => $entries,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function search(Request $request): JsonResponse
    {
        $patient = $request->user();
        abort_unless($patient->isPatient(), 403);

        $validated = $request->validate(['q' => 'bail|required|string|min:3|max:254']);
        $prefix = strtolower($validated['q']);
        $caregivers = User::where('role', 'caregiver')->whereNotNull('email_verified_at')
            ->whereRaw('substr(lower(email), 1, length(?)) = ?', [$prefix, $prefix])
            ->whereNotIn('id', $patient->caregivers()->select('users.id'))
            ->orderBy('email')->limit(5)->get(['id', 'name', 'email']);

        $matches = $caregivers->map(function (User $caregiver) {
            [$name, $domain] = explode('@', $caregiver->email, 2);

            return [
                'id' => $caregiver->id,
                'name' => $caregiver->name,
                'email_hint' => mb_substr($name, 0, 2).'•••@'.$domain,
            ];
        });

        return response()->json($matches)->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): Response
    {
        $user = $request->user();

        if ($user->isPatient()) {
            $patient = $user;
            $caregiver = $this->findCaregiver($request);
            $email = $patient->email;
        } else {
            abort_unless($user->hasVerifiedEmail(), 403, 'Verify your caregiver email first.');
            $validated = $request->validate(['email' => 'bail|required|string|email|max:255']);
            $email = strtolower($validated['email']);
            $patient = User::where('role', 'patient')->where('email', $email)->first();
            if (! $patient) {
                throw ValidationException::withMessages([
                    'email' => 'No patient account matches this email. Check the address and try again.',
                ]);
            }

            $caregiver = $user;
        }

        DB::transaction(function () use ($caregiver, $patient, $email, $user) {
            if ($patient->caregivers()->whereKey($caregiver->id)->exists()) {
                throw ValidationException::withMessages([
                    'email' => $user->isPatient()
                        ? 'This caregiver is already on your care team.'
                        : 'This patient is already connected to you.',
                ]);
            }

            $careRequest = CareRequest::firstOrCreate(
                ['caregiver_id' => $caregiver->id, 'patient_email' => $email],
                ['patient_id' => $patient->id, 'from_patient' => $user->isPatient()],
            );

            if (! $careRequest->patient_id) {
                // Reuse an unmatched request saved before registration was required.
                $careRequest->update(['patient_id' => $patient->id, 'from_patient' => $user->isPatient()]);
            } elseif (! $careRequest->wasRecentlyCreated) {
                throw ValidationException::withMessages([
                    'email' => $careRequest->isIncomingFor($user)
                        ? 'You already have a request from this person. Review it in Care team requests.'
                        : 'You already sent a request to this person. It’s still pending.',
                ]);
            }

            $recipient = $careRequest->from_patient ? $caregiver : $patient;

            if ($recipient->email_alerts) {
                $recipient->notify(new CareRequestReceived($careRequest->id));
            }
        }, 3);

        return response()->noContent(202);
    }

    public function accept(Request $request, int $id): Response
    {
        DB::transaction(function () use ($request, $id) {
            $careRequest = CareRequest::lockForUpdate()->findOrFail($id);
            abort_unless($careRequest->isIncomingFor($request->user()), 403);

            $caregiver = $careRequest->caregiver;
            abort_unless($caregiver->hasVerifiedEmail(), 409, 'The caregiver needs to verify their email.');

            $patient = $careRequest->patient;
            $patient->caregivers()->syncWithoutDetaching([$caregiver->id]);

            JournalAlert::deliver(
                $caregiver,
                $patient->id,
                'access-'.$careRequest->id,
                'access',
                'Care team connected',
                'You can now open the journal for '.$patient->name.'.'
            );
            $careRequest->delete();
        }, 3);

        return response()->noContent();
    }

    public function dismiss(Request $request, int $id): Response
    {
        $user = $request->user();
        $ownerColumn = $user->isPatient() ? 'patient_id' : 'caregiver_id';
        $removed = CareRequest::whereKey($id)->where($ownerColumn, $user->id)->delete();
        abort_unless($removed, 404);

        return response()->noContent();
    }

    private function findCaregiver(Request $request): User
    {
        $validated = $request->validate([
            'caregiver_id' => 'bail|required_without:email|integer|min:1',
            'email' => 'bail|required_without:caregiver_id|string|email|max:255',
        ]);
        $query = User::where('role', 'caregiver')->whereNotNull('email_verified_at');

        if (isset($validated['caregiver_id'])) {
            $caregiver = $query->find($validated['caregiver_id']);
        } else {
            $caregiver = $query->where('email', strtolower($validated['email']))->first();
        }

        if (! $caregiver) {
            throw ValidationException::withMessages(['email' => 'Choose a caregiver with a verified email address.']);
        }

        return $caregiver;
    }
}
