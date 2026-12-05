<?php

namespace App\Console\Commands;

use App\Models\CmsPage;
use App\Support\CmsRevisions;
use App\Support\ContactInformationConfiguration;
use App\Support\ContactInformationContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializeContactInformation extends Command
{
    protected $signature = 'cms:initialize-contact-information';

    protected $description = 'Import the approved practice contact and office information';

    public function handle(ContactInformationContent $content, ContactInformationConfiguration $configuration, CmsRevisions $revisions): int
    {
        try {
            $initialized = DB::transaction(function () use ($content, $configuration, $revisions): bool {
                $page = CmsPage::query()->firstOrCreate(['slug' => $content->slug()], [
                    'title' => $content->title(), 'layout' => $content->slug(),
                ]);
                if ($page->revisions()->exists()) {
                    return false;
                }

                return $revisions->initializePublished($page, $content->pack($configuration->validate($content->approved(), publishing: true)));
            }, attempts: 3);
        } catch (ValidationException) {
            $this->error('Review the bundled practice contact and office information.');

            return self::FAILURE;
        }

        $this->info($initialized ? 'Imported the approved practice contact and office information.' : 'Contact and office information history already exists.');

        return self::SUCCESS;
    }
}
