<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LeaveRequest;

class LeaveRequestController extends Controller
{
    /**
     * Technician applies for leave.
     */
    public function apply(Request $request)
    {
        $validated = $request->validate([
            'leave_type' => 'required|in:annual,casual,medical',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string',
        ]);

        $leave = LeaveRequest::create([
            'user_id' => $request->user()->id,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'reason' => $validated['reason'] ?? '',
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Leave request submitted successfully.',
            'leave' => $leave
        ], 201);
    }

    /**
     * Technician lists their leaves.
     */
    public function myLeaves(Request $request)
    {
        $leaves = LeaveRequest::where('user_id', $request->user()->id)->orderBy('created_at', 'desc')->get();
        return response()->json(['leaves' => $leaves], 200);
    }

    /**
     * Admin lists all leaves.
     */
    public function index(Request $request)
    {
        $leaves = LeaveRequest::with('user')->orderBy('created_at', 'desc')->get();
        return response()->json(['leaves' => $leaves], 200);
    }

    /**
     * Admin updates leave status.
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string'
        ]);

        $leave = LeaveRequest::findOrFail($id);
        
        $leave->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Leave request ' . $validated['status'] . '.',
            'leave' => $leave
        ], 200);
    }
}
