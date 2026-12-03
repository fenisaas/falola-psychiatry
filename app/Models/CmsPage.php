<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['slug', 'title', 'layout'])]
class CmsPage extends Model
{
    /** @return HasMany<CmsRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(CmsRevision::class);
    }

    /** @return HasOne<CmsRevision, $this> */
    public function currentDraft(): HasOne
    {
        return $this->hasOne(CmsRevision::class)->where('status', 'draft');
    }

    /** @return HasOne<CmsRevision, $this> */
    public function publishedRevision(): HasOne
    {
        return $this->hasOne(CmsRevision::class)->where('status', 'published');
    }
}
