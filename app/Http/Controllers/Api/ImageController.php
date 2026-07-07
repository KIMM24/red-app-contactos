<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Image\ImageResource;
use App\Models\Image;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImageController extends Controller
{
    private const MAX_IMAGES = 4;

    public function store(Request $request, User $user): JsonResponse
    {
        $existingImages = $user->images()->count();

        $request->validate([
            'images' => [
                'required',
                'array',
                function ($attribute, $value, $fail) use ($existingImages) {
                    if ($existingImages + count($value) > self::MAX_IMAGES) {
                        $fail('Un contacto no puede tener mas de '.self::MAX_IMAGES.' imagenes.');
                    }
                },
            ],
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $images = collect($request->file('images'))->map(function ($file) use ($user) {
            $path = $file->store('contacts', 'public');

            return $user->images()->create(['url' => $path]);
        });

        return response()->json([
            'message' => 'Imagenes agregadas correctamente',
            'data' => ImageResource::collection($images),
        ], 201);
    }

    public function destroy(Image $image): JsonResponse
    {
        $image->delete();

        return response()->json([
            'message' => 'Imagen eliminada correctamente',
        ], 200);
    }
}
