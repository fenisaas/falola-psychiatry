<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['disk', 'path', 'mime_type', 'alt_text', 'uploaded_by', 'original_name', 'width', 'height', 'byte_size'])]
class CmsMedia extends Model
{
    public const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    protected $table = 'cms_media';

    /** @return BelongsToMany<CmsRevision, $this> */
    public function revisions(): BelongsToMany
    {
        return $this->belongsToMany(CmsRevision::class, 'cms_revision_media');
    }

    public function isAvailable(): bool
    {
        if (! isset(self::IMAGE_TYPES[$this->mime_type])) {
            return false;
        }

        if ($this->disk === 'bundled') {
            return str_starts_with($this->path, 'images/') && ! str_contains($this->path, '..')
                && is_file(public_path($this->path));
        }

        return preg_match('~\Acms/images/[a-f0-9-]{36}\.(?:jpg|png|webp)\z~', $this->path) === 1
            && Storage::disk($this->disk)->exists($this->path);
    }

    public function isPrivateUpload(): bool
    {
        return $this->disk !== 'bundled' && $this->disk === config('cms.media_disk')
            && preg_match('~\Acms/images/[a-f0-9-]{36}\.(?:jpg|png|webp)\z~', $this->path) === 1;
    }

    public function hasStoredFile(): bool
    {
        return ($this->disk === 'bundled' || $this->isPrivateUpload()) && $this->isAvailable();
    }

    public function displayName(): string
    {
        return $this->original_name ?? basename($this->path);
    }

    /** @return BelongsTo<Administrator, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'uploaded_by');
    }

    public function url(bool $preview): string
    {
        return $this->disk === 'bundled'
            ? asset($this->path)
            : route($preview ? 'admin.homepage.media.show' : 'cms-media.show', $this);
    }

    /** @return array{id: int, name: string, url: string, alt: string, width: ?int, height: ?int, bytes: ?int, source: string} */
    public function pickerDetails(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name ?? basename($this->path),
            'url' => $this->url(preview: true),
            'alt' => $this->alt_text ?? '',
            'width' => $this->width,
            'height' => $this->height,
            'bytes' => $this->byte_size,
            'source' => $this->disk === 'bundled' ? 'Website image' : 'Upload',
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['width' => 'integer', 'height' => 'integer', 'byte_size' => 'integer'];
    }
}
