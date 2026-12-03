<?php

namespace App\Console\Commands;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsImages;
use App\Support\CmsRevisions;
use App\Support\HomepageConfiguration;
use App\Support\HomepageContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializeHomepage extends Command
{
    protected $signature = 'cms:initialize-homepage';

    protected $description = 'Initialize the homepage CMS with the approved public content';

    public function handle(HomepageContent $homepage, HomepageConfiguration $configuration, CmsImages $media, CmsRevisions $revisions): int
    {
        try {
            $initialized = DB::transaction(function () use ($homepage, $configuration, $media, $revisions): bool {
                CmsPage::query()->insertOrIgnore([
                    'slug' => HomepageContent::SLUG,
                    'layout' => 'home',
                    'title' => 'Homepage',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $page = CmsPage::query()->where('slug', HomepageContent::SLUG)->firstOrFail();
                $defaults = $homepage->approved();
                $imageAlt = [];

                foreach ($defaults as $fields) {
                    foreach ($fields['images'] ?? (isset($fields['image']) ? [$fields['image']] : []) as $image) {
                        $imageAlt[$image['bundled_path']] = $image['alt'];
                    }
                }

                $media->registerBundledImages($imageAlt);

                if ($page->revisions()->exists()) {
                    return false;
                }

                $ids = CmsMedia::query()->where('disk', 'bundled')->whereIn('path', array_keys($imageAlt))->pluck('id', 'path');

                $reference = function (array $image) use ($ids): array {
                    $path = $image['bundled_path'];
                    unset($image['bundled_path']);

                    return ['media_id' => $ids->get($path), ...$image];
                };

                foreach ($defaults as &$fields) {
                    if (isset($fields['images'])) {
                        $fields['images'] = array_map($reference, $fields['images']);
                    } elseif (isset($fields['image'])) {
                        $fields['image'] = $reference($fields['image']);
                    }
                }
                unset($fields);

                $content = $configuration->validate($defaults, publishing: true);

                return $revisions->initializePublished($page, $homepage->pack($content));
            }, attempts: 3);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($initialized ? 'The approved homepage is now the initial published revision.' : 'Homepage revisions already exist.');

        return self::SUCCESS;
    }
}
