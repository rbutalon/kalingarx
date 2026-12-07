<?php

namespace App\Http\Controllers;

use App\Models\JournalAlert;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:1000000']);
        $inbox = JournalAlert::visibleTo($request->user());

        return response()->json([
            'unread' => (clone $inbox)->whereNull('read_at')->count(),
            'email_enabled' => $request->user()->email_alerts,
            'reminder_window' => $request->user()->isPatient() ? $request->user()->reminder_window : null,
            'window_options' => User::REMINDER_WINDOWS,
            'entries' => $inbox->latest('id')->simplePaginate(15),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $id)
    {
        $alert = JournalAlert::visibleTo($request->user())->findOrFail($id);
        JournalAlert::visibleTo($request->user())->whereKey($alert->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function readAll(Request $request)
    {
        JournalAlert::visibleTo($request->user())->whereNull('read_at')->update(['read_at' => now()]);

        return response()->noContent();
    }

    public function preferences(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'email_enabled' => 'required_without:reminder_window|boolean',
            'reminder_window' => ['sometimes', 'required', 'integer', Rule::in(User::REMINDER_WINDOWS)],
        ]);
        if (isset($data['reminder_window'])) {
            abort_unless($user->isPatient(), 403);
            $user->reminder_window = (int) $data['reminder_window'];
        }
        if (isset($data['email_enabled'])) {
            $user->email_alerts = $request->boolean('email_enabled');
        }
        $user->save();

        return response()->noContent();
    }
}
