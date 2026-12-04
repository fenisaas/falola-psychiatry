<?php

namespace App\Console\Commands;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\AboutConfiguration;
use App\Support\AboutContent;
use App\Support\CmsImages;
use App\Support\CmsRevisions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializeAbout extends Command
{
    protected $signature = 'cms:initialize-about';

    protected $description = 'Initialize the About the Practice CMS with the approved public content';

    public function handle(AboutContent $about, AboutConfiguration $configuration, CmsImages $media, CmsRevisions $revisions): int
    {
        try {
            $initialized = DB::transaction(function () use ($about, $configuration, $media, $revisions): bool {
                CmsPage::query()->insertOrIgnore([
                    'slug' => AboutContent::SLUG,
                    'layout' => 'about',
                    'title' => AboutContent::TITLE,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $page = CmsPage::query()->where('slug', AboutContent::SLUG)->firstOrFail();

                if ($page->revisions()->exists()) {
                    return false;
                }

                $defaults = $about->approved();
                $imageAlt = [];

                foreach (['introduction', 'biography', 'appointment'] as $section) {
                    $image = $defaults[$section]['image'];
                    $imageAlt[$image['bundled_path']] = $image['alt'];
                }

                $media->registerBundledImages($imageAlt);
                $ids = CmsMedia::query()->where('disk', 'bundled')->whereIn('path', array_keys($imageAlt))->pluck('id', 'path');

                foreach (['introduction', 'biography', 'appointment'] as $section) {
                    $image = $defaults[$section]['image'];
                    $defaults[$section]['image'] = ['media_id' => $ids->get($image['bundled_path']), 'alt' => $image['alt']];
                }

                $content = $configuration->validate($defaults, publishing: true);

                return $revisions->initializePublished($page, $about->pack($content));
            }, attempts: 3);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($initialized ? 'The approved About page is now the initial published revision.' : 'About page revisions already exist.');

        return self::SUCCESS;
    }
}
