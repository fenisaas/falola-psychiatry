<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Support\CmsInitializers;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\InitialOwnerRegistration;
use App\Support\ReleaseFailure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductionReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_runtime_preflight_stops_the_release_before_initialization(): void
    {
        config(['app.debug' => true]);

        $this->artisan('release:prepare')
            ->expectsOutput('Release failed while runtime validation. Set APP_ENV=production, APP_DEBUG=false and SESSION_SECURE_COOKIE=true.')
            ->assertFailed();

        $this->assertDatabaseCount('cms_pages', 0);
        $this->assertDatabaseCount('administrators', 0);
    }

    public function test_registry_initializes_all_missing_modules_and_preserves_existing_history_when_a_module_is_added(): void
    {
        $cms = app(CmsInitializers::class);
        $this->assertSame(array_keys(config('cms.initializers')), $cms->initializeMissing());

        $owner = Administrator::factory()->owner()->create();
        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $published = $page->publishedRevision;
        $content = app(HomepageContent::class)->unpack($published);
        $content['hero']['heading'] = 'An existing unpublished edit';
        $draft = app(CmsRevisions::class)->saveDraft($page, $owner, app(HomepageContent::class)->pack($content), $published->version());

        $this->app->make(Kernel::class)->registerCommand(new ClosureCommand('cms:initialize-fixture-module', function (): void {
            $fixture = CmsPage::query()->create(['slug' => 'fixture', 'title' => 'Fixture', 'layout' => 'fixture']);
            app(CmsRevisions::class)->initializePublished($fixture, [['key' => 'intro', 'fields' => ['heading' => 'Fixture module']]]);
        }));
        config(['cms.initializers.fixture' => 'cms:initialize-fixture-module']);

        $this->assertSame(['fixture'], $cms->initializeMissing());
        $this->assertSame([], $cms->initializeMissing());
        $this->assertSame($published->id, $page->fresh()->publishedRevision->id);
        $this->assertSame($draft->id, $page->fresh()->currentDraft->id);
        $this->assertSame('An existing unpublished edit', app(HomepageContent::class)->unpack($draft->fresh())['hero']['heading']);
        $this->assertDatabaseCount('administrators', 1);
        $this->assertDatabaseCount('cms_pages', count(config('cms.initializers')));
        $this->assertDatabaseCount('cms_revisions', count(config('cms.initializers')) + 1);
    }

    public function test_an_initializer_must_create_a_revision_to_satisfy_release_readiness(): void
    {
        $this->app->make(Kernel::class)->registerCommand(new ClosureCommand('cms:initialize-incomplete-fixture', function (): void {
            CmsPage::query()->create(['slug' => 'fixture', 'title' => 'Fixture', 'layout' => 'fixture']);
        }));
        config(['cms.initializers' => ['fixture' => 'cms:initialize-incomplete-fixture']]);

        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('CMS initialization failed for fixture.');

        app(CmsInitializers::class)->initializeMissing();
    }

    public function test_malformed_deployment_authorization_fails_without_creating_records(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'falola-authorization-');
        config(['production.initial_owner_authorization' => $path]);
        File::put($path, '{"email":"invalid","token_hash":"invalid"}');

        try {
            app(InitialOwnerRegistration::class)->initialize();
            $this->fail('A malformed deployment artifact was accepted.');
        } catch (ReleaseFailure $exception) {
            $this->assertSame('The initial Owner deployment authorization is invalid.', $exception->getMessage());
            $this->assertDatabaseEmpty('initial_owner_authorizations');
            $this->assertDatabaseEmpty('administrators');
        } finally {
            File::delete($path);
        }
    }

    public function test_repeated_initialization_cannot_rebind_the_same_token_to_a_different_email(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'falola-authorization-');
        config(['production.initial_owner_authorization' => $path]);
        $hash = hash('sha256', 'synthetic authorization fixture');
        File::put($path, json_encode(['email' => 'authorized@example.test', 'token_hash' => $hash]));
        $registration = app(InitialOwnerRegistration::class);

        try {
            $registration->initialize();
            $before = DB::table('initial_owner_authorizations')->sole();
            File::put($path, json_encode(['email' => 'different@example.test', 'token_hash' => $hash]));

            try {
                $registration->initialize();
                $this->fail('A previously imported token was rebound to a different email.');
            } catch (ReleaseFailure $exception) {
                $this->assertSame('An existing initial Owner authorization cannot be assigned to a different email.', $exception->getMessage());
                $this->assertEquals($before, DB::table('initial_owner_authorizations')->sole());
                $this->assertDatabaseEmpty('administrators');
            }
        } finally {
            File::delete($path);
        }
    }
}
