<?php

namespace App\Console\Commands;

use App\Models\CmsPage;
use App\Support\AppointmentIntegrationConfiguration;
use App\Support\AppointmentIntegrationContent;
use App\Support\CmsRevisions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InitializeAppointmentIntegration extends Command
{
    protected $signature = 'cms:initialize-appointment-integration';

    protected $description = 'Import the approved Tebra destinations and presentation settings';

    public function handle(AppointmentIntegrationContent $content, AppointmentIntegrationConfiguration $configuration, CmsRevisions $revisions): int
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
            $this->error('Review the approved initial Tebra destinations before enabling the integration.');

            return self::FAILURE;
        }

        $this->info($initialized ? 'Imported the approved Tebra configuration.' : 'The Tebra configuration history already exists.');

        return self::SUCCESS;
    }
}
