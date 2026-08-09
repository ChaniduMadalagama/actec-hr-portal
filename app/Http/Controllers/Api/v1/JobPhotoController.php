<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class JobPhotoController extends Controller
{
    public function upload(Request $request, $id)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120', // Max 5MB
        ]);
        
        $job = \App\Models\Job::findOrFail($id);
        
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('job_photos', 'public');
            
            $photo = \App\Models\JobPhoto::create([
                'job_id' => $job->id,
                'uploaded_by' => auth()->id() ?? 1, // Fallback to 1 if auth not available
                'photo_path' => $path,
            ]);
            
            return response()->json(['message' => 'Photo uploaded successfully', 'photo' => $photo], 201);
        }
        
        return response()->json(['message' => 'No photo provided'], 400);
    }
}
