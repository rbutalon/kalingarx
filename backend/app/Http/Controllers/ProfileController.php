<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\CareRequest;
use App\Notifications\VerifyCaregiverEmail;
use App\Rules\PasswordInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        DB::transaction(function () use ($user) {
            $user->save();

            if ($user->wasChanged('email')) {
                CareRequest::where($user->isPatient() ? 'patient_id' : 'caregiver_id', $user->id)->delete();

                if ($user->isCaregiver()) {
                    $user->notify((new VerifyCaregiverEmail)->afterCommit());
                }
            }
        });

        if ($request->is('api/*')) {
            return response()->json($user->only(['id', 'name', 'email', 'role']));
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['bail', 'required', 'string', new PasswordInput(4096), 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
