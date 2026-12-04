<?php

namespace App\Console\Commands;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsImages;
use App\Support\CmsRevisions;
use App\Support\ServicesConfiguration;
use App\Support\ServicesContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializeServices extends Command
{
    protected $signature = 'cms:initialize-services';

    protected $description = 'Initialize the Services overview CMS with the approved public content';

    public function handle(ServicesContent $services, ServicesConfiguration $configuration, CmsImages $media, CmsRevisions $revisions): int
    {
        try {
            $initialized = DB::transaction(function () use ($services, $configuration, $media, $revisions): bool {
                CmsPage::query()->insertOrIgnore([
                    'slug' => ServicesContent::SLUG,
                    'layout' => 'services',
                    'title' => ServicesContent::TITLE,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $page = CmsPage::query()->where('slug', ServicesContent::SLUG)->firstOrFail();

                if ($page->revisions()->exists()) {
                    return false;
                }

                $defaults = $services->approved();
                $imageAlt = [];

                foreach (['introduction', 'telepsychiatry', 'appointment'] as $section) {
                    $image = $defaults[$section]['image'];
                    $imageAlt[$image['bundled_path']] = $image['alt'];
                }

                $media->registerBundledImages($imageAlt);
                $ids = CmsMedia::query()->where('disk', 'bundled')->whereIn('path', array_keys($imageAlt))->pluck('id', 'path');

                foreach (['introduction', 'telepsychiatry', 'appointment'] as $section) {
                    $image = $defaults[$section]['image'];
                    $defaults[$section]['image'] = ['media_id' => $ids->get($image['bundled_path']), 'alt' => $image['alt']];
                }

                $content = $configuration->validate($defaults, publishing: true);

                return $revisions->initializePublished($page, $services->pack($content));
            }, attempts: 3);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($initialized ? 'The approved Services overview is now the initial published revision.' : 'Services overview revisions already exist.');

        return self::SUCCESS;
    }
}
