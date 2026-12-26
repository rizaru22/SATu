<?php

namespace App\\Http\\Controllers;

use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Storage;
use Illuminate\\Support\\Str;

class QuestionImageUploadController
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);

        $file = $request->file('image');
        $extension = strtolower($file->extension() ?: 'png');
        $path = $file->storeAs('questions', Str::uuid().'.'.$extension, 'public');

        return response()->json([
            'url' => Storage::disk('public')->url($path),
        ]);
    }
}
