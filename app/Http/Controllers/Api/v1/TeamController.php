<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Team;

class TeamController extends Controller
{
    public function index()
    {
        return response()->json(Team::with('members')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $team = Team::create($validated);
        return response()->json($team, 201);
    }

    public function show($id)
    {
        $team = Team::with('members')->findOrFail($id);
        return response()->json($team);
    }

    public function update(Request $request, $id)
    {
        $team = Team::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $team->update($validated);
        return response()->json($team);
    }

    public function destroy($id)
    {
        $team = Team::findOrFail($id);
        $team->delete();
        return response()->json(['message' => 'Team deleted successfully']);
    }

    public function syncMembers(Request $request, $id)
    {
        $team = Team::findOrFail($id);

        $validated = $request->validate([
            'leader_id' => 'required|exists:users,id',
            'member_ids' => 'array',
            'member_ids.*' => 'exists:users,id',
        ]);

        $syncData = [];
        
        // Add leader
        $syncData[$validated['leader_id']] = ['is_leader' => true];

        // Add members
        if (!empty($validated['member_ids'])) {
            foreach ($validated['member_ids'] as $memberId) {
                if ($memberId != $validated['leader_id']) {
                    $syncData[$memberId] = ['is_leader' => false];
                }
            }
        }

        $team->members()->sync($syncData);

        return response()->json([
            'message' => 'Team members synced successfully',
            'team' => $team->load('members')
        ]);
    }
}
