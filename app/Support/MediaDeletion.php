<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Models\CmsMedia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class MediaDeletion
{
    public function __construct(private readonly MediaUsage $usage) {}

    public function delete(CmsMedia $media, Administrator $actor): bool
    {
        Gate::forUser($actor)->authorize('manage-administrators');
        $subject = 'Media asset #'.$media->id;
        AdminActivity::record('Attempted media deletion', $subject, $actor, isContent: true);

        $complete = false;
        DB::transaction(function () use ($media, $actor, $subject, &$complete): void {
            DB::table('cms_media')->where('id', $media->id)->update(['id' => $media->id]);
            $locked = CmsMedia::query()->findOrFail($media->id);
            abort_unless($locked->isPrivateUpload(), 409, 'Bundled or unrecognized assets are protected.');
            abort_if($this->usage->isReferenced($locked->id), 409, 'This asset is protected by a CMS revision.');
            abort_unless($locked->hasStoredFile(), 409, 'The file is unavailable. Its record is protected.');

            DB::table('cms_media_deletions')->insert([
                'media_id' => $locked->id,
                'disk' => $locked->disk,
                'path' => $locked->path,
                'name' => $locked->displayName(),
                'requested_at' => now(),
            ]);
            $locked->delete();
            AdminActivity::record('Removed media from library', $subject, $actor, isContent: true);
            DB::afterCommit(function () use ($media, $actor, &$complete): void {
                $complete = $this->finish($media->id, $actor);
            });
        }, attempts: 3);

        return $complete;
    }

    public function finish(int $id, Administrator $actor): bool
    {
        Gate::forUser($actor)->authorize('manage-administrators');

        return DB::transaction(function () use ($id, $actor): bool {
            DB::table('cms_media_deletions')->where('media_id', $id)->update(['media_id' => $id]);
            $pending = DB::table('cms_media_deletions')->where('media_id', $id)->first();
            if ($pending === null) {
                return true;
            }

            $source = new CmsMedia(['disk' => $pending->disk, 'path' => $pending->path]);
            if (! $source->isPrivateUpload() || CmsMedia::query()->where('disk', $source->disk)->where('path', $source->path)->exists()) {
                return false;
            }

            try {
                $disk = Storage::disk($source->disk);
                if ($disk->exists($source->path) && (! $disk->delete($source->path) || $disk->exists($source->path))) {
                    return false;
                }
            } catch (Throwable) {
                return false;
            }

            DB::table('cms_media_deletions')->where('media_id', $id)->delete();
            AdminActivity::record('Deleted media file', 'Media asset #'.$id, $actor, isContent: true);

            return true;
        }, attempts: 3);
    }
}
