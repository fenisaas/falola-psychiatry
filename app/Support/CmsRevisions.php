<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CmsRevisions
{
    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    public function saveDraft(CmsPage $page, Administrator $actor, array $sections): CmsRevision
    {
        Gate::forUser($actor)->authorize('manage-website-content');

        Validator::make(['sections' => $sections], [
            'sections' => ['required', 'list', 'max:40'],
            'sections.*' => ['required', 'array:key,fields,media_ids'],
            'sections.*.key' => ['required', 'string', 'max:80', 'alpha_dash:ascii', 'distinct'],
            'sections.*.fields' => ['present', 'array'],
            'sections.*.media_ids' => ['sometimes', 'list'],
            'sections.*.media_ids.*' => ['required', 'integer', 'exists:cms_media,id'],
        ])->validate();

        return DB::transaction(function () use ($page, $actor, $sections): CmsRevision {
            $this->lockPage($page);
            $revision = $this->makeDraft($page, $actor, $sections);
            AdminActivity::record('Saved draft', $page->title, $actor, 'draft', isContent: true);

            return $revision;
        }, attempts: 3);
    }

    public function publish(CmsPage $page, CmsRevision $revision, Administrator $actor): CmsRevision
    {
        Gate::forUser($actor)->authorize('manage-website-content');

        return DB::transaction(function () use ($page, $revision, $actor): CmsRevision {
            $this->lockPage($page);

            $draft = $page->currentDraft()->first();
            if ($draft === null || ! $draft->is($revision)) {
                throw ValidationException::withMessages(['revision' => 'Publish the current draft for this page.']);
            }

            $page->revisions()->where('status', 'published')->update(['status' => 'archived']);
            $draft->forceFill([
                'status' => 'published',
                'published_at' => now(),
                'published_by' => $actor->getKey(),
            ])->save();

            AdminActivity::record('Published revision', $page->title, $actor, 'published', isContent: true);

            return $draft;
        }, attempts: 3);
    }

    public function restoreAsDraft(CmsPage $page, CmsRevision $revision, Administrator $actor): CmsRevision
    {
        Gate::forUser($actor)->authorize('manage-website-content');

        return DB::transaction(function () use ($page, $revision, $actor): CmsRevision {
            $this->lockPage($page);
            $source = $page->revisions()->findOrFail($revision->getKey());

            $draft = $this->makeDraft($page, $actor, $source->sections, $source);
            AdminActivity::record('Restored revision '.$source->number.' as a draft', $page->title, $actor, 'draft', isContent: true);

            return $draft;
        }, attempts: 3);
    }

    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    private function makeDraft(CmsPage $page, Administrator $actor, array $sections, ?CmsRevision $source = null): CmsRevision
    {
        $page->revisions()->where('status', 'draft')->update(['status' => 'archived']);

        $revision = new CmsRevision;
        $revision->forceFill([
            'number' => ($page->revisions()->max('number') ?? 0) + 1,
            'sections' => $sections,
            'status' => 'draft',
            'created_by' => $actor->getKey(),
            'restored_from_id' => $source?->getKey(),
        ]);
        $page->revisions()->save($revision);

        $mediaIds = collect($sections)->flatMap(fn (array $section): array => $section['media_ids'] ?? [])->unique()->all();
        $revision->media()->attach($mediaIds);

        return $revision;
    }

    private function lockPage(CmsPage $page): void
    {
        // The write lock also serializes changes on SQLite, where SELECT FOR UPDATE is unavailable.
        DB::table('cms_pages')->where('id', $page->getKey())->update(['id' => $page->getKey()]);
        $page->refresh();
    }
}
