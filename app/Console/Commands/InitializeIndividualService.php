<?php

namespace App\Console\Commands;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsImages;
use App\Support\CmsRevisions;
use App\Support\IndividualServiceConfiguration;
use App\Support\IndividualServiceContent;
use App\Support\ServicePageCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializeIndividualService extends Command
{
    protected $signature = 'cms:initialize-individual-service {service}';

    protected $description = 'Initialize an individual service with its approved website content';

    public function handle(CmsImages $media, CmsRevisions $revisions): int
    {
        $service = $this->argument('service');

        if (! in_array($service, ServicePageCatalog::slugs(), true)) {
            $this->error('Choose an existing service slug.');

            return self::FAILURE;
        }

        $content = new IndividualServiceContent($service);

        try {
            $initialized = DB::transaction(function () use ($content, $media, $revisions): bool {
                $page = CmsPage::query()->firstOrCreate(['slug' => $content->slug()], [
                    'title' => $content->title(), 'layout' => 'service',
                ]);

                if ($page->revisions()->exists()) {
                    return false;
                }

                $defaults = $content->approved();
                $image = $defaults['hero']['image'];
                $media->registerBundledImages([$image['bundled_path'] => $image['alt']]);
                $id = CmsMedia::query()->where('disk', 'bundled')->where('path', $image['bundled_path'])->value('id');
                $defaults['hero']['image'] = ['media_id' => $id, 'alt' => $image['alt']];
                $validated = new IndividualServiceConfiguration($content)->validate($defaults, publishing: true);

                return $revisions->initializePublished($page, $content->pack($validated));
            }, attempts: 3);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($initialized ? 'The approved service is now the initial published revision.' : 'Service revisions already exist.');

        return self::SUCCESS;
    }
}
