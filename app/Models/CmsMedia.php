<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['disk', 'path', 'mime_type', 'alt_text', 'uploaded_by'])]
class CmsMedia extends Model
{
    protected $table = 'cms_media';
}
