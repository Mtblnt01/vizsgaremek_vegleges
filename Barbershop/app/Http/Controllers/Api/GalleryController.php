<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GalleryRequest;
use App\Models\GalleryImage;
use Illuminate\Http\JsonResponse;

class GalleryController extends Controller
{
    public function index(): JsonResponse
    {
        $images = GalleryImage::orderBy('created_at', 'desc')->get()->map(function ($image) {
            // Convert relative paths to absolute URLs so the frontend can load them
            if ($image->image_url && !str_starts_with($image->image_url, 'http')) {
                $image->image_url = url($image->image_url);
            }
            return $image;
        });

        return response()->json($images);
    }

    public function store(GalleryRequest $request): JsonResponse
    {
        $image = GalleryImage::create($request->validated());

        return response()->json([
            'message' => 'Galéria kép sikeresen hozzáadva.',
            'image' => $image,
        ], 201);
    }

    public function destroy(GalleryImage $galleryImage): JsonResponse
    {
        $galleryImage->delete();

        return response()->json([
            'message' => 'Galéria kép törölve.',
        ]);
    }
}
