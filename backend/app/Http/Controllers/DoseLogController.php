<?php

namespace App\Http\Controllers;

use App\Models\DoseLog;
use App\Services\DoseCalendar;
use Illuminate\Http\Request;

class DoseLogController extends Controller
{
    public function update(Request $request, DoseLog $dose, DoseCalendar $calendar)
    {
        $data = $request->validate(['status' => 'required|in:taken,missed']);
        abort_if($dose->due_date > $calendar->today()->toDateString(), 422, 'This dose is scheduled for a future day.');
        $changed = DoseLog::whereKey($dose->id)->where('status', 'pending')->update([
            'status' => $data['status'], 'logged_at' => now(),
        ]);
        if (! $changed) {
            abort_unless($dose->fresh()?->status === $data['status'], 409, 'This dose has already been updated. Refresh the journal.');
        }

        return response()->noContent();
    }
}
