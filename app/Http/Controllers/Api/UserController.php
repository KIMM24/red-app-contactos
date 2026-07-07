<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\User\UserCollection;
use App\Http\Resources\User\UserResource;
use App\Models\Image;
use App\Models\User;

class UserController extends Controller
{
   
    private const MAX_IMAGES = 4;

    public function index(): UserCollection
    {
        $users = User::query()
            ->withCount('images')
            ->addSelect(['image' => Image::query()
                ->select('url')
                ->whereColumn('imageable_id', 'users.id')
                ->where('imageable_type', User::class)
                ->oldest('id')
                ->limit(1),
            ])
            ->orderBy('id')
            ->get();

        return UserCollection::make($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:users,email',
            'phone' => 'required|string|max:20',
            'images' => 'nullable|array|max:'.self::MAX_IMAGES,
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'],
        ]);

        $this->attachImages($user, $request->file('images', []));

        return response()->json([
            'message' => 'Contacto creado correctamente',
            'data' => UserResource::make($user->load('images')),
        ], 201);
    }

    public function show(User $user): UserResource
    {
        return UserResource::make($user->load('images'));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $existingImages = $user->images()->count();

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|nullable|email|max:255|unique:users,email,'.$user->id,
            'phone' => 'sometimes|required|string|max:20',
            'images' => [
                'nullable',
                'array',
                function ($attribute, $value, $fail) use ($existingImages) {
                    if ($existingImages + count($value) > self::MAX_IMAGES) {
                        $fail('Un contacto no puede tener mas de '.self::MAX_IMAGES.' imagenes.');
                    }
                },
            ],
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $user->update(collect($validated)->only(['name', 'email', 'phone'])->toArray());

        $this->attachImages($user, $request->file('images', []));

        return response()->json([
            'message' => 'Contacto actualizado correctamente',
            'data' => UserResource::make($user->load('images')),
        ], 200);
    }

    public function destroy(User $user): JsonResponse
    {
        $userName = $user->name;
        $user->delete();

        return response()->json([
            'message' => "Contacto '{$userName}' eliminado correctamente",
        ], 200);
    }

    /**
     * @param  array<int, \Illuminate\Http\UploadedFile>  $files
     */
    private function attachImages(User $user, array $files): void
    {
        foreach ($files as $file) {
            $path = $file->store('contacts', 'public');
            $user->images()->create(['url' => $path]);
        }
    }
}
