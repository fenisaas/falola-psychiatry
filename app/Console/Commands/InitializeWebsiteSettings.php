<?php

namespace App\Console\Commands;

use App\Models\CmsPage;
use App\Support\CmsImages;
use App\Support\CmsRevisions;
use App\Support\WebsiteSettingsContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitializeWebsiteSettings extends Command
{
    protected $signature = 'cms:initialize-website-settings';

    protected $description = 'Initialize the approved website branding and shared presentation settings';

    public function handle(WebsiteSettingsContent $settings, CmsRevisions $revisions, CmsImages $images): int
    {
        $initialized = DB::transaction(function () use ($settings, $revisions, $images): bool {
            $page = CmsPage::query()->firstOrCreate(['slug' => WebsiteSettingsContent::SLUG], [
                'title' => WebsiteSettingsContent::TITLE,
                'layout' => WebsiteSettingsContent::SLUG,
            ]);

            if ($page->revisions()->exists()) {
                return false;
            }

            $images->registerBundledImages();

            return $revisions->initializePublished($page, $settings->pack($settings->approved()));
        }, attempts: 3);

        $this->info($initialized ? 'The approved website settings are published.' : 'Website settings revisions already exist.');

        return self::SUCCESS;
    }
}
