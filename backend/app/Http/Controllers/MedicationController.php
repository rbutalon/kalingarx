<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use Illuminate\Http\Request;

class MedicationController extends Controller
{
    public function index(Request $request)
    {
        $patientId = $request->user()->isPatient() ? $request->user()->id : $request->query('patient_id');
        $medications = Medication::where('patient_id', $patientId)->latest()->paginate(10);

        return view('medications.index', compact('medications'));
    }

    public function create()
    {
        return view('medications.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:users,id',
            'name' => 'required|string|max:255',
            'dosage' => 'required|string|max:100',
            'frequency' => 'required|string|max:100',
            'notes' => 'nullable|string',
            'pill_count' => 'nullable|integer|min:0',
            'refill_threshold' => 'nullable|integer|min:0',
        ]);

        $validated['added_by'] = $request->user()->id;

        $medication = Medication::create($validated);

        return redirect()->route('medications.show', $medication)
            ->with('success', 'Medication added successfully.');
    }

    public function show(Medication $medication)
    {
        $this->authorize('view', $medication); // see Policy note below
        $medication->load('schedules');

        return view('medications.show', compact('medication'));
    }

    public function edit(Medication $medication)
    {
        $this->authorize('update', $medication);
        return view('medications.edit', compact('medication'));
    }

    public function update(Request $request, Medication $medication)
    {
        $this->authorize('update', $medication);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'dosage' => 'required|string|max:100',
            'frequency' => 'required|string|max:100',
            'notes' => 'nullable|string',
            'pill_count' => 'nullable|integer|min:0',
            'refill_threshold' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $medication->update($validated);

        return redirect()->route('medications.show', $medication)
            ->with('success', 'Medication updated.');
    }

    public function destroy(Medication $medication)
    {
        $this->authorize('delete', $medication);
        $medication->delete();

        return redirect()->route('medications.index')->with('success', 'Medication removed.');
    }
}
