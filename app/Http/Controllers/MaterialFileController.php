<?php

namespace App\Http\Controllers;

use App\Models\LectureMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialFileController extends Controller
{
    /**
     * Stream a course file after checking the user may access the course.
     *
     * Files are returned as binary responses so browsers can seek inside
     * videos (HTTP range requests).
     */
    public function __invoke(Request $request, LectureMaterial $material): BinaryFileResponse|StreamedResponse
    {
        Gate::authorize('view', $material);

        $disk = Storage::disk(LectureMaterial::DISK);

        abort_unless($disk->exists($material->path), 404);

        if ($request->boolean('download')) {
            return $disk->download($material->path, $material->original_name);
        }

        return response()->file($disk->path($material->path), [
            'Content-Type' => $material->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
