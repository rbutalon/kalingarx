<?php

namespace App\Http\Controllers;

use App\Models\DoseLog;
use App\Models\JournalAlert;
use App\Services\DoseCalendar;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DoseLogController extends Controller
{
    public function update(Request $request, DoseLog $dose, DoseCalendar $calendar): Response
    {
        $validated = $request->validate(['status' => 'bail|required|string|in:taken,missed']);
        abort_if($dose->due_date > $calendar->today()->toDateString(), 422, 'This dose is scheduled for a future day.');

        DB::transaction(function () use ($dose, $validated) {
            $status = $validated['status'];
            // only the first recording can change a pending dose.
            $changed = DoseLog::whereKey($dose->id)
                ->where('status', 'pending')
                ->update(['status' => $status, 'logged_at' => now()]);

            if (! $changed) {
                abort_unless($dose->fresh()?->status === $status, 409, 'This dose has already been updated. Refresh the journal.');

                return;
            }

            foreach ($dose->patient->caregivers as $caregiver) {
                JournalAlert::deliver(
                    $caregiver,
                    $dose->patient_id,
                    'recorded-'.$dose->id,
                    'dose',
                    'Dose marked '.$status,
                    $dose->patient->name.' marked '.$dose->medication_name.' as '.$status.'.'
                );
            }
        }, 3);

        return response()->noContent();
    }
}
