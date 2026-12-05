<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CmsRevisions
{
    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    public function saveDraft(CmsPage $page, Administrator $actor, array $sections, ?string $expectedVersion = null): CmsRevision
    {
        Gate::forUser($actor)->authorize('manage-website-content');

        $this->validateSections($sections);

        return DB::transaction(function () use ($page, $actor, $sections, $expectedVersion): CmsRevision {
            $this->lockPage($page);
            $this->requireVersion($page, $expectedVersion);
            $revision = $this->makeDraft($page, $actor, $sections);
            AdminActivity::record('Saved draft', $page->title, $actor, 'draft', isContent: true);

            return $revision;
        }, attempts: 3);
    }

    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    public function publishChanges(CmsPage $page, Administrator $actor, array $sections, string $expectedVersion, ?Closure $beforePublish = null): CmsRevision
    {
        Gate::forUser($actor)->authorize('publish-website-content');
        $this->validateSections($sections);

        return DB::transaction(function () use ($page, $actor, $sections, $expectedVersion, $beforePublish): CmsRevision {
            $this->lockPage($page);
            $this->requireVersion($page, $expectedVersion);
            $beforePublish?->__invoke();
            $draft = $page->currentDraft()->first();

            if ($draft === null || $draft->sections != $sections) {
                $draft = $this->makeDraft($page, $actor, $sections);
            }

            $this->markPublished($page, $draft, $actor);
            AdminActivity::record('Published revision', $page->title, $actor, 'published', isContent: true);

            return $draft;
        }, attempts: 3);
    }

    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    public function initializePublished(CmsPage $page, array $sections): bool
    {
        $this->validateSections($sections);

        return DB::transaction(function () use ($page, $sections): bool {
            $this->lockPage($page);

            if ($page->revisions()->exists()) {
                return false;
            }

            $revision = $this->makeDraft($page, null, $sections);
            $this->markPublished($page, $revision, null);
            AdminActivity::record('Initialized published content', $page->title, publicationStatus: 'published', isContent: true);

            return true;
        }, attempts: 3);
    }

    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    private function validateSections(array $sections): void
    {
        Validator::make(['sections' => $sections], [
            'sections' => ['required', 'list', 'max:40'],
            'sections.*' => ['required', 'array:key,fields,media_ids'],
            'sections.*.key' => ['required', 'string', 'max:80', 'alpha_dash:ascii', 'distinct'],
            'sections.*.fields' => ['present', 'array'],
            'sections.*.media_ids' => ['sometimes', 'list'],
            'sections.*.media_ids.*' => ['required', 'integer', 'exists:cms_media,id'],
        ])->validate();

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

            $this->markPublished($page, $draft, $actor);
            AdminActivity::record('Published revision', $page->title, $actor, 'published', isContent: true);

            return $draft;
        }, attempts: 3);
    }

    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}>|null $sections */
    public function restoreAsDraft(CmsPage $page, CmsRevision $revision, Administrator $actor, ?string $expectedVersion = null, ?array $sections = null): CmsRevision
    {
        Gate::forUser($actor)->authorize('manage-website-content');

        if ($sections !== null) {
            $this->validateSections($sections);
        }

        return DB::transaction(function () use ($page, $revision, $actor, $expectedVersion, $sections): CmsRevision {
            $this->lockPage($page);
            $this->requireVersion($page, $expectedVersion);
            $source = $page->revisions()->findOrFail($revision->getKey());

            $draft = $this->makeDraft($page, $actor, $sections ?? $source->sections, $source);
            AdminActivity::record('Restored revision '.$source->number.' as a draft', $page->title, $actor, 'draft', isContent: true);

            return $draft;
        }, attempts: 3);
    }

    /** @param list<array{key: string, fields: array<string, mixed>, media_ids?: list<int>}> $sections */
    private function makeDraft(CmsPage $page, ?Administrator $actor, array $sections, ?CmsRevision $source = null): CmsRevision
    {
        $mediaIds = app(MediaUsage::class)->assetIds($sections);
        if ($mediaIds !== [] && CmsMedia::query()->whereKey($mediaIds)->orderBy('id')->lockForUpdate()->pluck('id')->count() !== count($mediaIds)) {
            throw ValidationException::withMessages(['sections' => 'An image was removed from the media library. Choose an available image.']);
        }

        $page->revisions()->where('status', 'draft')->update(['status' => 'archived']);

        $revision = new CmsRevision;
        $revision->forceFill([
            'number' => ($page->revisions()->max('number') ?? 0) + 1,
            'sections' => $sections,
            'status' => 'draft',
            'created_by' => $actor?->getKey(),
            'restored_from_id' => $source?->getKey(),
        ]);
        $page->revisions()->save($revision);

        $revision->media()->attach($mediaIds);

        return $revision;
    }

    private function markPublished(CmsPage $page, CmsRevision $revision, ?Administrator $actor): void
    {
        $page->revisions()->where('status', 'published')->update(['status' => 'archived']);
        $revision->forceFill([
            'status' => 'published',
            'published_at' => now(),
            'published_by' => $actor?->getKey(),
        ])->save();
    }

    private function requireVersion(CmsPage $page, ?string $expectedVersion): void
    {
        if ($expectedVersion !== null && $page->revisions()->latest('number')->first()?->version() !== $expectedVersion) {
            throw ValidationException::withMessages([
                'version' => 'Another administrator saved or published a newer version. Reload the editor before continuing.',
            ])->status(409);
        }
    }

    private function lockPage(CmsPage $page): void
    {
        // The write lock also serializes changes on SQLite, where SELECT FOR UPDATE is unavailable.
        DB::table('cms_pages')->where('id', $page->getKey())->update(['id' => $page->getKey()]);
        $page->refresh();
    }
}
