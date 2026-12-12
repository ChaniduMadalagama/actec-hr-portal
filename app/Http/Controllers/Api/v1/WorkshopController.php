<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Workshop;
use App\Models\WorkshopAllocation;

class WorkshopController extends Controller
{
    public function index()
    {
        return response()->json(Workshop::all());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $workshop = Workshop::create($validated);
        return response()->json($workshop, 201);
    }

    public function show($id)
    {
        $workshop = Workshop::findOrFail($id);
        return response()->json($workshop);
    }

    public function update(Request $request, $id)
    {
        $workshop = Workshop::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'address' => 'sometimes|required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $workshop->update($validated);
        return response()->json($workshop);
    }

    public function destroy($id)
    {
        $workshop = Workshop::findOrFail($id);
        $workshop->delete();
        return response()->json(['message' => 'Workshop deleted successfully']);
    }

    public function allocate(Request $request)
    {
        $validated = $request->validate([
            'workshop_id' => 'required|exists:workshops,id',
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'technician')],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $allocation = WorkshopAllocation::create($validated);

        return response()->json([
            'message' => 'Workshop allocated successfully',
            'allocation' => $allocation
        ], 201);
    }
}
