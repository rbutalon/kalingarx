<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Notifications\JournalPasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse|Response
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $request->validate([
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
        ]);

        if ($request->is('api/*')) {
            Password::sendResetLink($request->only('email'),
                fn ($user, $token) => $user->notify(new JournalPasswordReset($token)));

            return response()->noContent(202);
        }

        Password::sendResetLink($request->only('email'));

        // use the same response whether or not the account exists.
        return back()->with('status', 'If an account uses that email, you will receive a password reset link.');
    }
}
