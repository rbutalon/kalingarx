<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyCaregiverEmail;
use App\Rules\PasswordInput;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse|Response
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $request->validate([
            'name' => ['bail', 'required', 'string', 'max:255'],
            'role' => ['bail', 'sometimes', 'required', 'string', 'in:patient,caregiver'],
            'email' => ['bail', 'required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['bail', 'required', 'string', new PasswordInput, 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'role' => $request->input('role', 'patient'),
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        if ($user->isCaregiver()) {
            $user->notify(new VerifyCaregiverEmail);
        }

        Auth::login($user);

        if ($request->is('api/*')) {
            return response()->noContent(201);
        }

        return redirect(route('dashboard', absolute: false));
    }
}
