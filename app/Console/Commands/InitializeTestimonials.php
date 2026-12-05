<?php

namespace App\Console\Commands;

use App\Models\CmsPage;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\ReleaseFailure;
use App\Support\TestimonialCollection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitializeTestimonials extends Command
{
    protected $signature = 'cms:initialize-testimonials';

    protected $description = 'Initialize the testimonials collection from the current approved homepage';

    public function handle(TestimonialCollection $collection, HomepageContent $homepage, CmsRevisions $revisions): int
    {
        try {
            $initialized = DB::transaction(function () use ($collection, $homepage, $revisions): bool {
                $page = CmsPage::query()->firstOrCreate(['slug' => TestimonialCollection::SLUG], [
                    'title' => TestimonialCollection::TITLE,
                    'layout' => TestimonialCollection::SLUG,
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

        $this->info($initialized ? 'The approved testimonial collection is published.' : 'Testimonial revisions already exist.');

        return self::SUCCESS;
    }
}
