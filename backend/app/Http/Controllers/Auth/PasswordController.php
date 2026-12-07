<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\PasswordInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * update the user's password.
     */
    public function update(Request $request): RedirectResponse|Response
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['bail', 'required', 'string', new PasswordInput(4096), 'current_password'],
            'password' => ['bail', 'required', 'string', new PasswordInput, 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        if ($request->is('api/*')) {
            return response()->noContent();
        }

        return back()->with('status', 'password-updated');
    }
}
