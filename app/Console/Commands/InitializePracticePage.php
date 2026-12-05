<?php

namespace App\Console\Commands;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsImages;
use App\Support\CmsRevisions;
use App\Support\PracticePageConfiguration;
use App\Support\PracticePageContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializePracticePage extends Command
{
    protected $signature = 'cms:initialize-practice-page {page}';

    protected $description = 'Initialize an approved Telepsychiatry, Patient Information or Office Fees & Policies page';

    public function handle(CmsImages $media, CmsRevisions $revisions): int
    {
        $slug = $this->argument('page');
        if (! in_array($slug, PracticePageContent::slugs(), true)) {
            $this->error('Choose an existing practice page slug.');

            return self::FAILURE;
        }

        $content = new PracticePageContent($slug);

        try {
            $initialized = DB::transaction(function () use ($content, $media, $revisions): bool {
                $page = CmsPage::query()->firstOrCreate(['slug' => $content->slug()], [
                    'title' => $content->title(),
                    'layout' => $content->slug(),
                ]);

                if ($page->revisions()->exists()) {
                    return false;
                }

                $approved = $content->approved();
                $images = array_column($approved, 'image');
                $media->registerBundledImages(array_column($images, 'alt', 'bundled_path'));
                $ids = CmsMedia::query()->where('disk', 'bundled')->whereIn('path', array_column($images, 'bundled_path'))->pluck('id', 'path');

                foreach ($approved as $section => $fields) {
                    if (isset($fields['image'])) {
                        $image = $fields['image'];
                        $approved[$section]['image'] = ['media_id' => $ids->get($image['bundled_path']), 'alt' => $image['alt']];
                    }
                }

                $validated = new PracticePageConfiguration($content)->validate($approved, publishing: true);

                return $revisions->initializePublished($page, $content->pack($validated));
            }, attempts: 3);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($initialized ? 'The approved page is now the initial published revision.' : 'Page revisions already exist.');

        return self::SUCCESS;
    }
}
