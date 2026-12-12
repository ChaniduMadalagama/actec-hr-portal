<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        DB::transaction(function () use ($id) {
            $team = Team::query()->lockForUpdate()->findOrFail($id);
            abort_if($team->jobs()->whereIn('status', ['pending', 'in-route', 'in-progress', 'paused'])->exists(),
                409, 'Reassign or finish this team’s open jobs before deleting it.');
            $team->delete();
        }, 3);
        return response()->json(['message' => 'Team deleted successfully']);
    }

    public function syncMembers(Request $request, $id)
    {
        $technician = Rule::exists('users', 'id')->where('role', 'technician');
        $validated = $request->validate([
            'leader_id' => ['required', 'integer', $technician],
            'member_ids' => 'array',
            'member_ids.*' => ['integer', $technician],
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

        $team = DB::transaction(function () use ($id, $syncData) {
            $team = Team::query()->lockForUpdate()->findOrFail($id);
            $activeJobs = $team->jobs()->whereIn('status', ['in-route', 'in-progress', 'paused']);
            $currentRoster = $team->members()->get()->mapWithKeys(
                fn ($member) => [$member->id => ['is_leader' => (bool) $member->pivot->is_leader]],
            )->all();
            abort_if($currentRoster != $syncData && $activeJobs->exists(),
                409, 'Finish the team’s active jobs before changing its roster or leader.');
            $team->members()->sync($syncData);

            return $team;
        }, 3);

        return response()->json([
            'message' => 'Team members synced successfully',
            'team' => $team->load('members')
        ]);
    }
}
