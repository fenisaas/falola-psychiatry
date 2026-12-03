<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CmsRevision extends Model
{
    /** @return BelongsToMany<CmsMedia, $this> */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(CmsMedia::class, 'cms_revision_media');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
