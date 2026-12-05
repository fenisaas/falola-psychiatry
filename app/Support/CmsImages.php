<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Models\CmsMedia;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class CmsImages
{
    /** @param array<string, string> $alternativeText */
    public function registerBundledImages(array $alternativeText = []): void
    {
        $records = [];
        $timestamp = now();

        if (! is_dir(public_path('images'))) {
            return;
        }

        foreach (File::allFiles(public_path('images')) as $file) {
            $path = 'images/'.$file->getRelativePathname();
            $info = @getimagesize($file->getPathname());

            if ($info === false || ! isset(CmsMedia::IMAGE_TYPES[$info['mime']])) {
                continue;
            }

            $records[] = [
                'disk' => 'bundled',
                'path' => $path,
                'mime_type' => $info['mime'],
                'alt_text' => $alternativeText[$path] ?? null,
                'original_name' => $file->getFilename(),
                'width' => $info[0],
                'height' => $info[1],
                'byte_size' => $file->getSize(),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        $indexed = array_column($records, null, 'path');
        $registered = CmsMedia::query()->where('disk', 'bundled')->whereIn('path', array_keys($indexed))->pluck('path')->flip()->all();
        foreach (array_chunk(array_diff_key($indexed, $registered), 50) as $batch) {
            CmsMedia::query()->insertOrIgnore($batch);
        }

        $incomplete = CmsMedia::query()->where('disk', 'bundled')
            ->where(fn ($query) => $query->whereNull('original_name')->orWhereNull('width')->orWhereNull('height')->orWhereNull('byte_size'));
        foreach ($incomplete->lazyById() as $image) {
            foreach (array_intersect_key($indexed[$image->path] ?? [], array_flip(['original_name', 'width', 'height', 'byte_size'])) as $attribute => $value) {
                CmsMedia::query()->whereKey($image->id)->whereNull($attribute)->update([$attribute => $value]);
            }
        }
    }

    public function upload(UploadedFile $file, ?string $alt, Administrator $actor, string $pageTitle = 'Homepage', ?int $replacementFor = null): CmsMedia
    {
        abort_unless(extension_loaded('gd'), 503, 'Image uploads require the GD extension.');

        $source = $file->getPathname();
        $info = @getimagesize($source);
        $mime = $info['mime'] ?? null;
        $extension = CmsMedia::IMAGE_TYPES[$mime] ?? null;
        $submittedExtension = strtolower($file->getClientOriginalExtension());

        if ($submittedExtension === 'jpeg') {
            $submittedExtension = 'jpg';
        }

        if ($extension === null || $submittedExtension !== $extension || $info[0] * $info[1] > 16_000_000) {
            throw ValidationException::withMessages(['image' => 'Choose a JPEG, PNG or WebP image with a matching file extension and at most 16 megapixels.']);
        }

        $store = Storage::disk(config('cms.media_disk'));
        $path = 'cms/images/'.Str::uuid().'.'.$extension;
        $stream = $this->encode($source, $extension);
        $size = fstat($stream)['size'];

        try {
            if (! $store->put($path, $stream, 'private')) {
                throw new RuntimeException('The CMS image could not be stored.');
            }

            return DB::transaction(function () use ($path, $mime, $alt, $actor, $file, $info, $size, $pageTitle, $replacementFor): CmsMedia {
                $media = CmsMedia::query()->create([
                    'disk' => config('cms.media_disk'),
                    'path' => $path,
                    'mime_type' => $mime,
                    'alt_text' => $alt,
                    'uploaded_by' => $actor->id,
                    'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                    'width' => $info[0],
                    'height' => $info[1],
                    'byte_size' => $size,
                ]);
                AdminActivity::record('Uploaded '.Str::lower($pageTitle).' image', $pageTitle.' media', $actor, isContent: true);
                if ($replacementFor !== null) {
                    AdminActivity::record('Uploaded replacement as a new asset', 'Media asset #'.$replacementFor.' → #'.$media->id, $actor, isContent: true);
                }

                return $media;
            });
        } catch (Throwable $exception) {
            $store->delete($path);

            throw $exception;
        } finally {
            fclose($stream);
        }
    }

    /** @return resource */
    private function encode(string $source, string $extension)
    {
        $image = @imagecreatefromstring(file_get_contents($source));
        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages(['image' => 'The image could not be decoded. Choose a valid JPEG, PNG or WebP file.']);
        }

        $stream = tmpfile();
        if ($stream === false) {
            throw new RuntimeException('The CMS image could not be prepared for storage.');
        }

        imagesavealpha($image, true);
        $encoded = match ($extension) {
            'jpg' => imagejpeg($image, $stream, 92),
            'png' => imagepng($image, $stream),
            'webp' => imagewebp($image, $stream, 90),
        };

        if (! $encoded || fstat($stream)['size'] === 0) {
            fclose($stream);

            throw ValidationException::withMessages(['image' => 'The image could not be prepared for storage.']);
        }

        rewind($stream);

        return $stream;
    }
}
