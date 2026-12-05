<?php

namespace App\Support;

use App\Models\CmsPage;
use Illuminate\Support\Facades\Artisan;

final class CmsInitializers
{
    /** @return list<string> */
    public function initializeMissing(): array
    {
        $initialized = [];

        foreach ($this->registry() as $slug => $initializer) {
            if ($this->hasRevisions($slug)) {
                continue;
            }

            [$command, $parameters] = is_string($initializer) ? [$initializer, []] : $initializer;
            if (Artisan::call($command, ['--no-interaction' => true] + $parameters) !== 0 || ! $this->hasRevisions($slug)) {
                throw new ReleaseFailure("CMS initialization failed for {$slug}. Check the bundled content and database permissions.");
            }

            $initialized[] = $slug;
        }

        app(CmsImages::class)->registerBundledImages();

        return $initialized;
    }

    public function verifyInitialized(): void
    {
        $slugs = array_keys($this->registry());
        $initialized = CmsPage::query()->whereIn('slug', $slugs)->has('revisions')->count();

        if ($initialized !== count($slugs)) {
            throw new ReleaseFailure('Required CMS modules have no revision history. Check the release initialization output.');
        }
    }

    /** @return array<string, string|array{string, array<string, string>}> */
    private function registry(): array
    {
        $initializers = config('cms.initializers');
        if (empty($initializers)) {
            throw new ReleaseFailure('The CMS initialization registry is empty. Check the application image.');
        }

        return $initializers;
    }

    private function hasRevisions(string $slug): bool
    {
        return CmsPage::query()->where('slug', $slug)->has('revisions')->exists();
    }
}
