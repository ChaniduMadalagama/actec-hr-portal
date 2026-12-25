<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\SiteContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebsiteCmsController extends Controller
{
    public function show(SiteContentService $cms): JsonResponse
    {
        return response()->json([
            'content' => $cms->getHomeContent(),
            'inquiries' => $cms->getInquiries(),
            'updatedAt' => $cms->getLastUpdatedAt(),
        ]);
    }

    public function update(Request $request, SiteContentService $cms): JsonResponse
    {
        $validated = $request->validate([
            'content' => 'required|array',
        ]);

        $updated = $cms->saveOverrides($validated['content']);

        return response()->json([
            'message' => 'Website content published immediately.',
            'content' => $updated,
            'updatedAt' => $cms->getLastUpdatedAt(),
        ]);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|file|mimes:jpg,jpeg,png,webp,avif,svg|max:5120',
        ]);

        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = 'kck-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6)) . '.' . $ext;
        $path = $file->storeAs('cms', $filename, 'public');

        return response()->json([
            'message' => 'Image uploaded.',
            'url' => '/storage/' . $path,
        ], 201);
    }

    public function reset(Request $request, SiteContentService $cms): JsonResponse
    {
        $section = $request->input('section');
        $content = $cms->resetSection(is_string($section) ? $section : null);

        return response()->json([
            'message' => $section ? "Reset '{$section}' to factory defaults." : 'Reset entire website to factory defaults.',
            'content' => $content,
            'updatedAt' => $cms->getLastUpdatedAt(),
        ]);
    }

    public function submitPublicInquiry(Request $request, SiteContentService $cms): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:60',
            'email' => 'nullable|string|max:140',
            'contact' => 'nullable|string|max:140',
            'service' => 'nullable|string|max:140',
            'subject' => 'nullable|string|max:160',
            'message' => 'nullable|string|max:2000',
            'source_page' => 'nullable|string|max:160',
        ]);

        if (!empty($validated['contact']) && empty($validated['phone']) && empty($validated['email'])) {
            if (str_contains($validated['contact'], '@')) {
                $validated['email'] = $validated['contact'];
            } else {
                $validated['phone'] = $validated['contact'];
            }
            $validated['subject'] = $validated['subject'] ?? 'Quick Callback / Newsletter';
        }

        $entry = $cms->addInquiry($validated);

        return response()->json([
            'message' => 'Thank you! Your request has been sent to the KCK dispatch desk.',
            'inquiryId' => $entry['id'],
        ], 201);
    }

    public function updateInquiry(Request $request, string $id, SiteContentService $cms): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:new,contacted,closed',
        ]);

        if (!$cms->updateInquiryStatus($id, $validated['status'])) {
            return response()->json(['message' => 'Inquiry not found.'], 404);
        }

        return response()->json(['message' => 'Inquiry status updated.']);
    }

    public function destroyInquiry(string $id, SiteContentService $cms): JsonResponse
    {
        if (!$cms->deleteInquiry($id)) {
            return response()->json(['message' => 'Inquiry not found.'], 404);
        }

        return response()->json(['message' => 'Inquiry deleted.']);
    }
}
