<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActivity extends Model
{
    public const UPDATED_AT = null;

    public static function record(
        string $action,
        string $subject,
        ?Administrator $actor = null,
        ?string $publicationStatus = null,
        bool $isContent = false,
    ): void {
        $activity = new self;
        $activity->forceFill([
            'administrator_id' => $actor?->getKey(),
            'actor_name' => $actor?->name ?? 'Artisan',
            'action' => $action,
            'subject' => $subject,
            'publication_status' => $publicationStatus,
            'is_content' => $isContent,
        ])->save();
    }
}
