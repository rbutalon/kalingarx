<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\VerifyCaregiverEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class CaregiverVerificationController extends Controller
{
    public function resend(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isCaregiver(), 403);
        if (! $user->hasVerifiedEmail()) {
            $user->notify(new VerifyCaregiverEmail);
        }

        return response()->noContent();
    }

    public function verify(User $user, string $hash)
    {
        abort_unless($user->isCaregiver() && hash_equals(sha1($user->email), $hash), 403);
        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect(rtrim(config('app.frontend_url'), '/').'/journal/care-team');
    }
}
