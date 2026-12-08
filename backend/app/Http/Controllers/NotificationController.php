<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => 'bail|sometimes|integer|min:1|max:1000000']);
        $user = $request->user();
        $inbox = JournalAlert::visibleTo($user);

        return response()->json([
            'unread' => (clone $inbox)->whereNull('read_at')->count(),
            'email_enabled' => $user->email_alerts,
            'reminder_window' => $user->isPatient() ? $user->reminder_window : null,
            'window_options' => User::REMINDER_WINDOWS,
            'entries' => $inbox->latest('id')->simplePaginate(15),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $id): Response
    {
        $alert = JournalAlert::visibleTo($request->user())->findOrFail($id);
        JournalAlert::visibleTo($request->user())
            ->whereKey($alert->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function readAll(Request $request): Response
    {
        JournalAlert::visibleTo($request->user())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function preferences(Request $request): Response
    {
        $user = $request->user();
        $validated = $request->validate([
            'email_enabled' => 'bail|required_without:reminder_window|boolean',
            'reminder_window' => ['bail', 'sometimes', 'required', 'integer', Rule::in(User::REMINDER_WINDOWS)],
        ]);

        if (isset($validated['reminder_window'])) {
            abort_unless($user->isPatient(), 403);
            $user->reminder_window = (int) $validated['reminder_window'];
        }

        if (isset($validated['email_enabled'])) {
            $user->email_alerts = $request->boolean('email_enabled');
        }
        $user->save();

        return response()->noContent();
    }
}
