<?php

namespace App\Console\Commands;

use App\Models\CmsPage;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\InsuranceCollection;
use App\Support\ReleaseFailure;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitializeInsurance extends Command
{
    protected $signature = 'cms:initialize-insurance';

    protected $description = 'Initialize the accepted insurance collection from the approved homepage';

    public function handle(InsuranceCollection $collection, HomepageContent $homepage, CmsRevisions $revisions): int
    {
        try {
            $initialized = DB::transaction(function () use ($collection, $homepage, $revisions): bool {
                $page = CmsPage::query()->firstOrCreate(['slug' => InsuranceCollection::SLUG], [
                    'title' => InsuranceCollection::TITLE,
                    'layout' => InsuranceCollection::SLUG,
                ]);

                if ($page->revisions()->exists()) {
                    return false;
                }

                return $revisions->initializePublished($page, $collection->pack($collection->legacyRows($homepage->published())));
            }, attempts: 3);
        } catch (ReleaseFailure $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($initialized ? 'The approved insurance providers are published.' : 'Insurance revisions already exist.');

        return self::SUCCESS;
    }
}
