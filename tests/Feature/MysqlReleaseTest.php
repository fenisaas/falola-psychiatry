<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Providers\AppServiceProvider;
use App\Support\CmsInitializers;
use App\Support\CmsRevisions;
use App\Support\ContactPhoneSnapshot;
use App\Support\HomepageContent;
use App\Support\InitialOwnerRegistration;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MysqlReleaseTest extends TestCase
{
    use DatabaseMigrations;

    private ?string $releaseStorage = null;

    protected function tearDown(): void
    {
        $this->app->instance('env', 'testing');
        parent::tearDown();

        if ($this->releaseStorage !== null) {
            File::deleteDirectory($this->releaseStorage);
        }
    }

    public function test_mysql_release_preserves_authorization_cms_and_existing_owner_across_repeated_runs(): void
    {
        $this->configureProduction();
        config(['session.driver' => 'cookie']);
        (new AppServiceProvider($this->app))->register();
        Notification::fake();
        $token = $this->writeAuthorization();

        $output = new BufferedOutput;
        $firstExit = Artisan::call('release:prepare', [], $output);
        $firstLog = $output->fetch();
        $this->assertSame(0, $firstExit, $firstLog);
        $this->assertStringContainsString('Release: initialized home, about, services, service-adhd', $firstLog);
        $this->assertStringContainsString('Release: Initial Owner registration is awaiting browser setup.', $firstLog);
        $this->assertStringNotContainsString($token, $firstLog);
        $this->assertStringNotContainsString(hash('sha256', $token), $firstLog);
        $this->assertStringNotContainsString('release-owner@example.test', $firstLog);
        $authorization = DB::table('initial_owner_authorizations')->sole();

        $this->get('/up')->assertOk()->assertExactJson(['status' => 'ready']);
        $this->get('/')->assertOk()->assertSee('Personalized, Evidence-Based Psychiatric Care');
        $this->get('/admin')->assertRedirectToRoute('admin.login');
        $this->get('/admin/register')->assertOk()->assertSee('Verify setup token')->assertDontSee('release-owner@example.test');
        $this->assertGreaterThan(0, DB::table('sessions')->count());
        $this->assertDatabaseEmpty('administrators');
        $this->assertSame(0, Artisan::call('release:prepare', [], $output));
        $output->fetch();
        $this->assertEquals($authorization, DB::table('initial_owner_authorizations')->sole());

        $csrf = Str::random(40);
        $this->withSession(['_token' => $csrf])
            ->post('/admin/register/verify', ['_token' => $csrf, 'setup_token' => $token])->assertRedirectToRoute('admin.register');
        $this->get('/admin/register')->assertOk()->assertSee('release-owner@example.test');
        $this->post('/admin/register', [
            '_token' => session()->token(),
            'name' => 'Release Owner',
            'password' => 'Synthetic release Owner password 748!',
            'password_confirmation' => 'Synthetic release Owner password 748!',
        ])->assertRedirectToRoute('admin.login');

        $first = Administrator::query()->sole();
        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $homepage = app(HomepageContent::class);
        $revisions = app(CmsRevisions::class);
        $sections = $homepage->unpack($page->publishedRevision);
        $path = 'cms/images/'.Str::uuid().'.webp';
        $image = file_get_contents(public_path('images/home/hero-mountains.webp'));
        $disk = Storage::disk('local');
        $this->assertTrue($disk->put($path, $image));

        try {
            $media = CmsMedia::query()->create(['disk' => 'local', 'path' => $path, 'mime_type' => 'image/webp', 'uploaded_by' => $first->id]);
            $sections['hero']['heading'] = 'Existing published homepage content';
            $sections['hero']['images'][0] = ['media_id' => $media->id, 'alt' => 'Existing published upload', 'position' => 'mountains'];
            $published = $revisions->publishChanges($page, $first, $homepage->pack($sections), $page->publishedRevision->version());
            $sections['hero']['heading'] = 'Existing unpublished homepage edit';
            $draft = $revisions->saveDraft($page, $first, $homepage->pack($sections), $published->version());

            $secondExit = Artisan::call('release:prepare', [], $output);
            $secondLog = $output->fetch();
            $this->assertSame(0, $secondExit, $secondLog);
            $this->assertStringContainsString('Release: CMS history is already initialized.', $secondLog);
            $this->assertStringContainsString('Release: Initial Owner registration is permanently closed.', $secondLog);

            $this->assertSame($first->getAuthPassword(), $first->fresh()->getAuthPassword());
            $this->assertSame($published->id, $page->fresh()->publishedRevision->id);
            $this->assertSame($draft->id, $page->fresh()->currentDraft->id);
            $this->assertTrue($published->media()->whereKey($media->id)->exists());
            $this->assertSame($image, $disk->get($path));
            $this->assertDatabaseCount('administrators', 1);
            $this->assertDatabaseCount('cms_revisions', count(config('cms.initializers')) + 2);
            Notification::assertNothingSent();
            $this->get('/admin/register')->assertNotFound();
            $this->get('/up')->assertOk()->assertExactJson(['status' => 'ready']);
            $this->get('/')->assertOk()->assertSee('Existing published homepage content')->assertDontSee('Existing unpublished homepage edit');
            $this->get(route('cms-media.show', $media))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

            $this->assertTrue($disk->delete($path));
            $this->get(route('cms-media.show', $media))->assertNotFound();
            $this->get('/')->assertOk()->assertSee('Existing published homepage content')->assertSee(route('cms-media.show', $media));
        } finally {
            $disk->delete($path);
        }
    }

    public function test_mysql_release_without_an_authorization_keeps_the_website_ready_and_registration_closed(): void
    {
        $this->configureProduction();
        $output = new BufferedOutput;
        $this->assertSame(0, Artisan::call('release:prepare', [], $output));
        $this->assertStringContainsString('no deployment authorization', $output->fetch());
        $this->get('/live')->assertOk();
        $this->get('/up')->assertOk()->assertExactJson(['status' => 'ready']);
        $this->get('/')->assertOk();
        $this->get('/admin/register')->assertNotFound();
        $this->get('/admin')->assertRedirectToRoute('admin.login');
        $this->assertDatabaseEmpty('administrators');
    }

    public function test_mysql_readiness_requires_initialized_modules_complete_schema_and_available_storage(): void
    {
        $this->configureProduction();

        $this->get('/live')->assertOk()->assertExactJson(['status' => 'live']);
        $this->get('/up')->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
        $this->get('/')->assertOk()->assertSee('Personalized, Evidence-Based Psychiatric Care');

        app(CmsInitializers::class)->initializeMissing();
        $this->get('/up')->assertOk();

        $snapshot = app(ContactPhoneSnapshot::class);
        $baseline = $snapshot->confirmed();
        $this->assertNotNull($baseline);
        $directory = storage_path('app/private/contact-phone');
        rename($directory, $directory.'-held');
        file_put_contents($directory, 'Unavailable directory');
        try {
            $this->get('/up')->assertServiceUnavailable();
            $this->get('/live')->assertOk();
        } finally {
            unlink($directory);
            rename($directory.'-held', $directory);
        }
        $snapshot->locked(fn () => $snapshot->pending());
        $this->get('/up')->assertOk();
        $this->assertSame($baseline, $snapshot->confirmed());

        CmsPage::query()->where('slug', 'office-fees-policies')->firstOrFail()->revisions()->delete();
        $this->get('/up')->assertServiceUnavailable();
        $this->get('/office-fees-policies')->assertOk()->assertSee('Office Fees & Practice Policies');
        $this->assertSame(['office-fees-policies'], app(CmsInitializers::class)->initializeMissing());
        $this->get('/up')->assertOk();

        CmsPage::query()->where('slug', 'testimonials')->firstOrFail()->revisions()->delete();
        $this->get('/up')->assertServiceUnavailable();
        $this->get('/')->assertOk()->assertViewHas('testimonials', []);
        $this->assertSame(['testimonials'], app(CmsInitializers::class)->initializeMissing());
        $this->get('/up')->assertOk();

        CmsPage::query()->where('slug', 'accepted-insurance')->firstOrFail()->revisions()->delete();
        $this->get('/up')->assertServiceUnavailable();
        $this->get('/')->assertOk()->assertViewHas('insurers', []);
        $this->assertSame(['accepted-insurance'], app(CmsInitializers::class)->initializeMissing());
        $this->get('/up')->assertOk();

        $settings = CmsPage::query()->where('slug', 'website-settings')->firstOrFail()->publishedRevision;
        $settings->forceFill(['status' => 'archived'])->save();
        $this->get('/up')->assertServiceUnavailable();
        $this->get('/contact')->assertOk()->assertSee('Some site links and branding are temporarily unavailable');
        $settings->forceFill(['status' => 'published'])->save();
        $this->get('/up')->assertOk();

        $home = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $home->publishedRevision->forceFill(['status' => 'draft'])->save();
        $this->get('/up')->assertOk();
        $this->get('/')->assertOk()->assertSee('Personalized, Evidence-Based Psychiatric Care');

        DB::statement('CREATE TEMPORARY TABLE cms_media (id BIGINT UNSIGNED NOT NULL)');
        try {
            $this->get('/up')->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
        } finally {
            DB::statement('DROP TEMPORARY TABLE cms_media');
        }

        $this->get('/up')->assertOk();
        $originalStoragePath = storage_path();
        $this->app->useStoragePath($originalStoragePath.'/unavailable');
        try {
            $this->get('/up')->assertServiceUnavailable();
            $this->get('/live')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        } finally {
            $this->app->useStoragePath($originalStoragePath);
        }
    }

    public function test_mysql_readiness_rejects_a_connection_with_no_application_tables(): void
    {
        $this->configureProduction();
        config(['database.connections.mysql.prefix' => 'empty_schema_']);
        $connection = DB::connection();
        $connection->setTablePrefix('empty_schema_');

        try {
            $this->get('/up')->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
            $this->get('/')->assertServiceUnavailable()->assertDontSee('Personalized, Evidence-Based Psychiatric Care');
            $this->get('/contact')->assertServiceUnavailable()->assertDontSee('tel:+16593466314');
            $this->get('/live')->assertOk();
        } finally {
            $connection->setTablePrefix('');
        }
    }

    public function test_mysql_serializes_two_concurrent_initial_owner_registrations(): void
    {
        $this->configureProduction();
        $this->writeAuthorization();
        app(InitialOwnerRegistration::class)->initialize();
        $authorization = DB::table('initial_owner_authorizations')->sole();
        $workers = [
            $this->registrationWorker($authorization->id, 'First Worker'),
            $this->registrationWorker($authorization->id, 'Second Worker'),
        ];

        try {
            DB::beginTransaction();
            try {
                DB::table('administrator_account_lock')->where('id', 1)->lockForUpdate()->first();
                foreach ($workers as $worker) {
                    $worker->start();
                    $this->assertTrue($worker->waitUntil(fn (string $type, string $output): bool => str_contains($output, 'attempting')));
                }

                foreach ($workers as $worker) {
                    $this->assertTrue($worker->isRunning());
                    $this->assertSame("attempting\n", $worker->getOutput());
                }
                $this->assertDatabaseEmpty('administrators');
            } finally {
                DB::rollBack();
            }

            $outcomes = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $outcomes[] = trim(str_replace("attempting\n", '', $worker->getOutput()));
            }

            $this->assertEqualsCanonicalizing(['created', 'closed'], $outcomes);
            $this->assertSame('release-owner@example.test', Administrator::query()->sole()->email);
            $this->assertNotNull(DB::table('initial_owner_authorizations')->sole()->consumed_at);
            $this->assertNotNull(DB::table('administrator_account_lock')->sole()->initial_owner_established_at);
            $this->assertDatabaseCount('admin_activities', 1);
        } finally {
            foreach ($workers as $worker) {
                $worker->stop();
            }
        }
    }

    private function registrationWorker(int $authorization, string $name): Process
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            echo "attempting\n";
            try {
                $app->make(App\Support\InitialOwnerRegistration::class)->complete(
                    (int) $argv[1], time() + 60, $argv[2], 'Synthetic concurrent Owner password!'
                );
                echo "created\n";
            } catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                echo "closed\n";
            }
            PHP;

        return new Process([PHP_BINARY, '-r', $code, (string) $authorization, $name], base_path(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_URL' => '',
            'DB_SOCKET' => '',
            'DB_HOST' => (string) config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => (string) config('database.connections.mysql.database'),
            'DB_USERNAME' => (string) config('database.connections.mysql.username'),
            'DB_PASSWORD' => (string) config('database.connections.mysql.password'),
            'SESSION_DRIVER' => 'database',
            'BCRYPT_ROUNDS' => '4',
        ], timeout: 15);
    }

    private function configureProduction(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('This test exercises the MySQL production release and readiness path.');
        }

        $this->releaseStorage = sys_get_temp_dir().'/falola-mysql-release-'.Str::uuid();
        foreach (['app/private', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            File::ensureDirectoryExists($this->releaseStorage.'/'.$directory);
        }
        $this->app->useStoragePath($this->releaseStorage);
        config(['filesystems.disks.local.root' => storage_path('app/private')]);

        $this->app->instance('env', 'production');
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'app.url' => 'https://falola.example.test',
            'session.driver' => 'database',
            'session.secure' => true,
            'cache.default' => 'database',
            'production.initial_owner_authorization' => $this->releaseStorage.'/authorization.json',
            'admin.password_reset_enabled' => false,
            'mail.default' => 'log',
        ]);
    }

    private function writeAuthorization(): string
    {
        $token = bin2hex(random_bytes(32));
        File::put(config('production.initial_owner_authorization'), json_encode([
            'email' => 'release-owner@example.test',
            'token_hash' => hash('sha256', $token),
        ], JSON_THROW_ON_ERROR));

        return $token;
    }
}
