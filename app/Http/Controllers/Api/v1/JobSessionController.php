<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class JobSessionController extends Controller
{
    public function pause(Request $request, $id)
    {
        $job = \App\Models\Job::findOrFail($id);
        
        // Find the active session and end it
        $activeSession = \App\Models\JobSession::where('job_id', $job->id)
            ->whereNull('end_time')
            ->first();
            
        if ($activeSession) {
            $activeSession->update([
                'end_time' => now(),
                'end_lat' => $request->latitude,
                'end_lng' => $request->longitude,
            ]);
        }
        
        $job->update(['status' => 'paused']); // Ensure 'paused' is an enum or string accepted by DB
        
        return response()->json(['message' => 'Job paused successfully', 'job' => $job]);
    }

    public function resume(Request $request, $id)
    {
        $job = \App\Models\Job::findOrFail($id);
        
        // Create a new session
        \App\Models\JobSession::create([
            'job_id' => $job->id,
            'start_time' => now(),
            'start_lat' => $request->latitude,
            'start_lng' => $request->longitude,
        ]);
        
        $job->update(['status' => 'in-progress']);
        
        return response()->json(['message' => 'Job resumed successfully', 'job' => $job]);
    }
}
