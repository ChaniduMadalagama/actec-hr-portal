<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\JobPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class JobPhotoController extends Controller
{
    public function upload(Request $request, Job $job)
    {
        $userId = $request->user()->id;
        abort_unless($job->assigned_to === $userId || $job->team?->members->contains($userId), 403);
        abort_unless(in_array($job->status, ['in-progress', 'completed'], true), 422, 'Photos can be added during or after the job.');

        $request->validate([
            'photo' => 'required_without:photos|prohibits:photos|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'photos' => 'required_without:photo|array|min:1|max:4',
            'photos.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $batch = $request->hasFile('photos');
        $files = $batch ? $request->file('photos') : [$request->file('photo')];
        abort_if($batch && array_sum(array_map(fn ($file) => $file->getSize(), $files)) > 7 * 1024 * 1024, 422, 'Select photos totaling 7 MB or less.');

        $disk = $batch ? 'local' : 'public';
        $directory = $batch ? 'private-job-photos' : 'job_photos';
        $paths = [];

        try {
            $photos = DB::transaction(function () use ($job, $userId, $files, $disk, $directory, &$paths) {
                $photos = [];
                foreach ($files as $file) {
                    $path = $file->store($directory, $disk);
                    abort_if($path === false, 500, 'Could not store the job photo.');
                    $paths[] = $path;
                    $photos[] = JobPhoto::create([
                        'job_id' => $job->id,
                        'uploaded_by' => $userId,
                        'photo_path' => $path,
                    ]);
                }

                return $photos;
            });
        } catch (Throwable $error) {
            if ($paths !== []) {
                Storage::disk($disk)->delete($paths);
            }

            throw $error;
        }

        return response()->json($batch
            ? ['message' => 'Photos uploaded successfully.', 'photos' => $photos]
            : ['message' => 'Photo uploaded successfully.', 'photo' => $photos[0]], 201);
    }

    public function index(Job $job)
    {
        $photos = JobPhoto::query()->whereBelongsTo($job)->with('uploader:id,name')->latest()->get();

        return response()->json(['photos' => $photos->map(fn (JobPhoto $photo) => [
            'id' => $photo->id,
            'uploadedBy' => $photo->uploader?->name,
            'uploadedAt' => $photo->created_at?->toIso8601String(),
        ])]);
    }

    public function show(Job $job, JobPhoto $photo)
    {
        abort_unless($photo->job_id === $job->id, 404);
        $disk = Storage::disk(str_starts_with($photo->photo_path, 'private-job-photos/') ? 'local' : 'public');
        abort_unless($disk->exists($photo->photo_path), 404);

        return $disk->response($photo->photo_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
