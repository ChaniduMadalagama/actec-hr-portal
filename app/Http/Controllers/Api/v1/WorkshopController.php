<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Workshop;
use App\Models\WorkshopAllocation;
use App\Models\User;
use App\Services\StaffingAvailability;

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
        DB::transaction(function () use ($id) {
            $workshop = Workshop::query()->lockForUpdate()->findOrFail($id);
            abort_if($workshop->allocations()->exists(), 409, 'This workshop has allocation history and cannot be deleted.');
            $workshop->delete();
        });
        return response()->json(['message' => 'Workshop deleted successfully']);
    }

    public function allocations(Workshop $workshop)
    {
        $today = now('Asia/Colombo')->toDateString();

        return response()->json($workshop->allocations()
            ->with(['user:id,name', 'allocator:id,name'])
            ->orderByDesc('start_date')->orderByDesc('id')->get()
            ->map(function (WorkshopAllocation $allocation) use ($today) {
                $end = $allocation->end_date ?? $allocation->start_date;

                return [
                    'id' => $allocation->id,
                    'technician' => $allocation->user->name,
                    'allocatedBy' => $allocation->allocator?->name,
                    'startDate' => $allocation->start_date,
                    'endDate' => $end,
                    'status' => match (true) {
                        $allocation->cancelled_at !== null => 'Cancelled',
                        $allocation->start_date > $today => 'Upcoming',
                        $end < $today => 'Past',
                        default => 'Active',
                    },
                ];
            }));
    }

    public function updateAllocation(Request $request, Workshop $workshop, int $allocation, StaffingAvailability $availability)
    {
        $dates = $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        DB::transaction(function () use ($workshop, $allocation, $dates, $availability, $request) {
            $record = $workshop->allocations()->lockForUpdate()->findOrFail($allocation);
            abort_if($record->cancelled_at !== null, 409, 'A cancelled allocation cannot be edited.');
            User::query()->lockForUpdate()->findOrFail($record->user_id);
            $availability->confirm([$record->user_id], $dates['start_date'], $dates['end_date'],
                $request->boolean('confirm_conflicts'), $workshop->id, $record->id);
            $record->update($dates);
        }, 3);

        return response()->noContent();
    }

    public function cancelAllocation(Workshop $workshop, int $allocation)
    {
        DB::transaction(function () use ($workshop, $allocation) {
            $record = $workshop->allocations()->lockForUpdate()->findOrFail($allocation);
            if ($record->cancelled_at === null) {
                $record->forceFill(['cancelled_at' => now()])->save();
            }
        }, 3);

        return response()->noContent();
    }

    public function allocate(Request $request, StaffingAvailability $availability)
    {
        $validated = $request->validate([
            'workshop_id' => 'required|exists:workshops,id',
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'technician')],
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        $allocation = DB::transaction(function () use ($validated, $request, $availability) {
            $workshop = Workshop::query()->lockForUpdate()->findOrFail($validated['workshop_id']);

            User::query()->lockForUpdate()->findOrFail($validated['user_id']);
            $availability->confirm([$validated['user_id']], $validated['start_date'],
                $validated['end_date'] ?? $validated['start_date'], $request->boolean('confirm_conflicts'), $workshop->id);

            return $workshop->allocations()->create($validated + ['allocated_by' => $request->user()->id]);
        }, 3);

        return response()->json([
            'message' => 'Workshop allocated successfully',
            'allocation' => $allocation
        ], 201);
    }
}
