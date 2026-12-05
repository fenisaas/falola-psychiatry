<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CmsRevision extends Model
{
    public function version(): string
    {
        return $this->getKey().':'.$this->status;
    }

    /** @return BelongsToMany<CmsMedia, $this> */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(CmsMedia::class, 'cms_revision_media');
    }

    /** @return BelongsTo<CmsPage, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'cms_page_id');
    }

    /** @return BelongsTo<Administrator, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'created_by');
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
