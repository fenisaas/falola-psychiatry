<?php

namespace App\Http\Controllers;

use App\Models\CmsMedia;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CmsImageController extends Controller
{
    public function show(CmsMedia $media): StreamedResponse
    {
        $visible = $media->revisions()->where('status', 'published')->get()->contains(
            fn (CmsRevision $revision): bool => collect($revision->sections)->contains(
                fn (array $section): bool => ($section['fields']['visible'] ?? true)
                    && in_array($media->id, $section['fields']['public_media_ids'] ?? $section['media_ids'] ?? [], true),
            ),
        );

        abort_unless($visible, 404);

        return $this->image($media);
    }

    public function preview(CmsMedia $media): StreamedResponse
    {
        return $this->image($media);
    }

    private function image(CmsMedia $media): StreamedResponse
    {
        abort_unless($media->disk !== 'bundled' && $media->isAvailable(), 404);

        return Storage::disk($media->disk)->response($media->path, basename($media->path), [
            'Cache-Control' => 'no-store',
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
