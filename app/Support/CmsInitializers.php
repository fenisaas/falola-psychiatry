<?php

namespace App\Support;

use App\Models\CmsPage;
use Illuminate\Support\Facades\Artisan;

final class CmsInitializers
{
    /** @return list<string> */
    public function initializeMissing(): array
    {
        $initializers = config('cms.initializers');
        if (empty($initializers)) {
            throw new ReleaseFailure('The CMS initialization registry is empty. Check the application image.');
        }

        $initialized = [];

        foreach ($initializers as $slug => $command) {
            if ($this->hasRevisions($slug)) {
                continue;
            }

            if (Artisan::call($command, ['--no-interaction' => true]) !== 0 || ! $this->hasRevisions($slug)) {
                throw new ReleaseFailure("CMS initialization failed for {$slug}. Check the bundled content and database permissions.");
            }

            $initialized[] = $slug;
        }

        return $initialized;
    }

    private function hasRevisions(string $slug): bool
    {
        return CmsPage::query()->where('slug', $slug)->has('revisions')->exists();
    }
}
