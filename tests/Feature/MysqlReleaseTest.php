<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\TestCase;

class MysqlReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_release_prepares_cms_and_owner_once_across_repeated_runs(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('The release integration test exercises MySQL named locks.');
        }

        $this->app->instance('env', 'production');
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.url' => 'https://falola.example.test',
            'session.secure' => true,
            'production.owner.enabled' => true,
            'production.owner.name' => 'Release Owner',
            'production.owner.email' => 'release-owner@example.test',
            'admin.password_reset_enabled' => true,
            'mail.default' => 'smtp',
            'mail.from.address' => 'sender@example.test',
        ]);
        Notification::fake();

        $output = new BufferedOutput;
        $firstExit = Artisan::call('release:prepare', [], $output);
        $firstLog = $output->fetch();
        $this->assertSame(0, $firstExit, $firstLog);
        $this->assertStringContainsString('Release: initialized home, about, services.', $firstLog);
        $this->assertStringContainsString('Release: SMTP accepted the first Owner activation email.', $firstLog);

        $first = Administrator::query()->sole();
        $published = CmsPage::query()->with('publishedRevision')->get()->pluck('publishedRevision.id', 'slug')->all();

        $secondExit = Artisan::call('release:prepare', [], $output);
        $secondLog = $output->fetch();
        $this->assertSame(0, $secondExit, $secondLog);
        $this->assertStringContainsString('Release: CMS history is already initialized.', $secondLog);
        $this->assertStringContainsString('Release: an active Owner already exists.', $secondLog);

        $this->assertSame($first->getAuthPassword(), $first->fresh()->getAuthPassword());
        $this->assertSame($published, CmsPage::query()->with('publishedRevision')->get()->pluck('publishedRevision.id', 'slug')->all());
        $this->assertDatabaseCount('administrators', 1);
        $this->assertDatabaseCount('cms_revisions', 3);
        Notification::assertCount(1);
    }
}
