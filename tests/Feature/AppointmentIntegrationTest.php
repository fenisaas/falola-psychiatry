<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Support\AppointmentIntegrationContent;
use App\Support\CmsRevisions;
use App\Support\ContactPublication;
use App\Support\TebraPublication;
use App\Support\TebraSnapshot;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AppointmentIntegrationTest extends TestCase
{
    use DatabaseMigrations;

    private const FIXTURE = 'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=local_fixture';

    private const FALLBACK = 'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=local_fallback';

    private const PORTAL = 'https://portal.kareo.com/pp-webapp/app/new/login/';

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = sys_get_temp_dir().'/falola-tebra-'.Str::uuid();
        File::ensureDirectoryExists($this->storage.'/app/private');
        $this->app->useStoragePath($this->storage);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        File::deleteDirectory($this->storage);
    }

    public function test_initialization_imports_the_approved_configuration_without_duplicate_revisions(): void
    {
        $this->initialize();
        $revision = $this->page()->publishedRevision;

        $this->artisan('cms:initialize-appointment-integration')->assertSuccessful();

        $this->assertSame($revision->id, $this->page()->publishedRevision->id);
        $this->assertDatabaseCount('cms_revisions', 1);
        $this->get('/appointments')->assertOk()->assertViewHas('iframeEnabled', true)
            ->assertViewHas('schedulerUrl', config('tebra.scheduler_url'))
            ->assertSee(':src="schedulerUrl"', false)->assertDontSee('Load Secure Scheduler');
        $this->get('/patient-portal')->assertOk()->assertViewHas('patientPortalUrl', config('tebra.portal_url'))->assertDontSee('<iframe', false);
    }

    public function test_an_editor_can_save_and_preview_a_private_draft_but_cannot_publish_it(): void
    {
        $this->initialize();
        $this->get(route('admin.appointment-integration.edit'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.appointment-integration.preview'))->assertRedirectToRoute('admin.login');
        $this->login();
        $this->get(route('admin.appointment-integration.edit'))->assertOk()->assertSee('Appointment Integration');
        [$content, $version] = $this->working();
        $content['scheduling']['url'] = self::FIXTURE;
        $content['portal']['url'] = self::PORTAL;

        $draft = $this->putJson(route('admin.appointment-integration.draft'), compact('content', 'version'))->assertOk();
        $this->postJson(route('admin.appointment-integration.publish'), [
            'content' => $content, 'version' => $draft->json('version'), 'confirmed' => true,
        ])->assertForbidden();

        $this->get('/appointments')->assertDontSee(self::FIXTURE);
        $this->get(route('admin.appointment-integration.preview'))->assertOk()
            ->assertSee(self::FIXTURE)->assertSee('Tebra scheduler preview')->assertDontSee('<iframe', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get(route('admin.appointment-integration.preview', ['section' => 'portal']))
            ->assertOk()->assertSee(self::PORTAL)->assertDontSee('<iframe', false);
    }

    public function test_owner_publication_updates_all_consumers_and_restore_remains_private_until_published(): void
    {
        $this->initialize();
        $this->login(owner: true);
        $baseline = $this->page()->publishedRevision;
        [$content, $version] = $this->working();
        $content['scheduling']['url'] = self::FIXTURE;
        $content['fallback']['url'] = self::FALLBACK;
        $content['portal']['url'] = self::PORTAL;
        $content['embed'] = ['mode' => 'external', 'timeout_ms' => 7500];

        $this->postJson(route('admin.appointment-integration.publish'), compact('content', 'version'))
            ->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $state = $this->publish($content, $version);
        $revision = $this->page()->publishedRevision;

        config(['tebra.scheduler_url' => 'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=environment_changed']);
        $this->get('/appointments')->assertOk()->assertViewHas('schedulerUrl', self::FIXTURE)->assertViewHas('fallbackUrl', self::FALLBACK)
            ->assertViewHas('iframeEnabled', false)->assertHeaderMissing('Content-Security-Policy')->assertSee(self::FALLBACK)->assertDontSee('<iframe', false);
        $this->get('/patient-portal')->assertOk()->assertViewHas('patientPortalUrl', self::PORTAL);
        $this->get('/patient-information')->assertOk()->assertSee(self::PORTAL)->assertSee(route('appointments'));
        $this->get('/services/adhd')->assertOk()->assertSee(self::PORTAL)->assertSee(route('appointments'))->assertDontSee(self::FIXTURE);
        $this->assertSame($revision->id, app(TebraSnapshot::class)->confirmed()['revision']);
        $this->assertDatabaseHas('admin_activities', ['action' => 'Published revision', 'subject' => AppointmentIntegrationContent::TITLE]);

        $this->post(route('admin.appointment-integration.restore', $baseline), ['version' => $state['version']])
            ->assertRedirectToRoute('admin.appointment-integration.edit');
        $this->get('/appointments')->assertViewHas('schedulerUrl', self::FIXTURE);
        [$restored, $restoredVersion] = $this->working();
        $this->publish($restored, $restoredVersion);
        $this->get('/appointments')->assertViewHas('schedulerUrl', app(AppointmentIntegrationContent::class)->unpack($baseline)['scheduling']['url']);
        $this->get(route('admin.appointment-integration.preview', ['revision' => $revision->id]))->assertSee(self::FALLBACK);
    }

    public function test_stale_publication_does_not_replace_the_confirmed_handoff(): void
    {
        $this->initialize();
        $this->login(owner: true);
        $snapshot = app(TebraSnapshot::class);
        [$content, $version] = $this->working();
        $prior = $snapshot->confirmed();
        $content['scheduling']['url'] = self::FIXTURE;
        $this->putJson(route('admin.appointment-integration.draft'), compact('content', 'version'))->assertOk();

        $this->postJson(route('admin.appointment-integration.publish'), compact('content', 'version') + ['confirmed' => true])->assertConflict();

        $this->assertSame($prior, $snapshot->confirmed());
        $this->assertSame($prior['revision'], $this->page()->publishedRevision->id);
    }

    public function test_server_rejects_unapproved_urls_credentials_paths_and_redirect_parameters(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        foreach ([
            'http://d2oe0ra32qx05a.cloudfront.net/?practiceKey=fixture',
            'https://d2oe0ra32qx05a.cloudfront.net.example.test/?practiceKey=fixture',
            'https://127.0.0.1/?practiceKey=fixture',
            'https://user:pass@d2oe0ra32qx05a.cloudfront.net/?practiceKey=fixture',
            'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=fixture&redirect=https://example.test/',
            'https://d2oe0ra32qx05a.cloudfront.net/redirect?practiceKey=fixture',
        ] as $url) {
            $content['scheduling']['url'] = $url;
            $this->putJson(route('admin.appointment-integration.draft'), compact('content', 'version'))
                ->assertUnprocessable()->assertJsonValidationErrors('content.scheduling.url');
        }

        $content['scheduling']['url'] = self::FIXTURE;
        $content['portal']['url'] = self::PORTAL.'?redirect=https://example.test';
        $content['fallback']['url'] = '';
        $this->putJson(route('admin.appointment-integration.draft'), compact('content', 'version'))
            ->assertUnprocessable()->assertJsonValidationErrors('content.portal.url');
        $this->assertNull($this->page()->currentDraft);
    }

    public function test_verification_records_the_actor_and_exact_revision_without_contacting_tebra(): void
    {
        Http::fake();
        $this->initialize();
        $actor = $this->login();
        [$content, $version] = $this->working();
        $route = route('admin.appointment-integration.verification');
        $this->postJson($route, compact('version') + ['type' => 'configuration'])->assertOk()->assertJsonPath('policy.result', 'passed');
        $this->postJson($route, compact('version') + ['type' => 'manual', 'result' => 'passed'])->assertUnprocessable();
        $this->postJson($route, compact('version') + ['type' => 'manual', 'result' => 'passed', 'attested' => true])
            ->assertOk()->assertJsonPath('manual.result', 'passed')->assertJsonPath('successful.actor', $actor->name);
        $content['scheduling']['url'] = self::FIXTURE;
        $new = $this->putJson(route('admin.appointment-integration.draft'), compact('content', 'version'))->assertOk()->json('version');

        $this->getJson($route.'?version='.rawurlencode($new))->assertOk()->assertJsonPath('manual', null)->assertJsonPath('policy', null);
        $this->assertDatabaseHas('appointment_integration_verifications', ['cms_revision_id' => $this->page()->publishedRevision->id, 'type' => 'manual', 'result' => 'passed']);
        Http::assertNothingSent();
    }

    public function test_an_outage_uses_only_the_latest_authenticated_published_copy(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['scheduling']['url'] = self::FIXTURE;
        $content['portal']['url'] = self::PORTAL;
        $content['fallback']['url'] = self::FALLBACK;
        $published = $this->publish($content, $version);
        $content['scheduling']['url'] = 'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=private_draft';
        $this->putJson(route('admin.appointment-integration.draft'), ['content' => $content, 'version' => $published['version']])->assertOk();

        $this->offline(function (): void {
            $this->get('/appointments')->assertOk()->assertCookieMissing(config('session.cookie'))
                ->assertViewHas('schedulerUrl', self::FIXTURE)->assertViewHas('fallbackUrl', self::FALLBACK)
                ->assertDontSee('private_draft')->assertDontSee(config('tebra.scheduler_url'))->assertSee(':src="schedulerUrl"', false);
            $this->get('/patient-portal')->assertOk()->assertViewHas('patientPortalUrl', self::PORTAL);
            $this->get('/live')->assertOk();
        });
    }

    public function test_pending_commit_recovers_from_mysql_and_never_serves_the_old_destinations_during_an_outage(): void
    {
        $this->initialize();
        $actor = $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['scheduling']['url'] = self::FIXTURE;
        $snapshot = app(TebraSnapshot::class);
        $page = $this->page();
        $pending = app(CmsRevisions::class)->publishChanges(
            $page, $actor, app(AppointmentIntegrationContent::class)->pack($content), $version,
            beforePublish: $snapshot->pending(...),
        );

        $this->assertNull($snapshot->confirmed());
        $this->offline(fn () => $this->assertPhoneFallback());
        $this->get('/appointments')->assertOk()->assertViewHas('schedulerUrl', self::FIXTURE);
        $this->assertSame($pending->id, $snapshot->confirmed()['revision']);
        $this->offline(fn () => $this->get('/appointments')->assertOk()->assertViewHas('schedulerUrl', self::FIXTURE));
    }

    public function test_a_rolled_back_pending_write_reconciles_the_previous_confirmed_mysql_revision(): void
    {
        $this->initialize();
        $snapshot = app(TebraSnapshot::class);
        $before = $snapshot->confirmed();
        DB::beginTransaction();
        try {
            $snapshot->pending();
            $this->page()->publishedRevision->forceFill(['status' => 'archived'])->save();
        } finally {
            DB::rollBack();
        }

        $this->offline(fn () => $this->assertPhoneFallback());
        $this->get('/appointments')->assertOk()->assertViewHas('schedulerUrl', $before['content']['scheduling']['url']);
        $this->assertSame($before, $snapshot->confirmed());
    }

    public function test_a_failed_pending_file_write_prevents_a_database_publication(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['scheduling']['url'] = self::FIXTURE;
        $path = storage_path('app/private/tebra/publication.json');
        File::delete($path);
        File::ensureDirectoryExists($path);

        $this->postJson(route('admin.appointment-integration.publish'), compact('content', 'version') + ['confirmed' => true])
            ->assertServiceUnavailable()->assertDontSee($path);

        $this->assertSame($version, $this->page()->publishedRevision->version());
        $this->assertDatabaseCount('cms_revisions', 1);
        $this->offline(fn () => $this->assertPhoneFallback());
    }

    public function test_a_tampered_snapshot_cannot_be_used_and_is_repaired_by_healthy_mysql_reads(): void
    {
        $this->initialize();
        $before = app(TebraSnapshot::class)->confirmed();
        $path = storage_path('app/private/tebra/publication.json');
        File::put($path, str_replace('k_1_110057', 'not_confirmed', File::get($path)));

        $this->offline(fn () => $this->assertPhoneFallback());
        $this->get('/appointments')->assertOk()->assertViewHas('schedulerUrl', $before['content']['scheduling']['url']);
        $this->assertSame($before, app(TebraSnapshot::class)->confirmed());
    }

    private function initialize(): void
    {
        $this->artisan('cms:initialize-appointment-integration')->assertSuccessful();
        $this->assertTrue(app(TebraPublication::class)->reconcile());
    }

    private function login(bool $owner = false): Administrator
    {
        $actor = ($owner ? Administrator::factory()->owner() : Administrator::factory())->create();
        $this->actingAs($actor, 'admin')->withSession(['admin.session_version' => $actor->session_version]);

        return $actor;
    }

    private function page(): CmsPage
    {
        return CmsPage::query()->where('slug', AppointmentIntegrationContent::SLUG)->sole();
    }

    private function working(): array
    {
        $page = $this->page();
        $revision = $page->currentDraft ?? $page->publishedRevision;

        return [app(AppointmentIntegrationContent::class)->unpack($revision), $revision->version()];
    }

    private function publish(array $content, string $version): array
    {
        return $this->postJson(route('admin.appointment-integration.publish'), compact('content', 'version') + ['confirmed' => true])
            ->assertOk()->assertJsonPath('handoffConfirmed', true)->json();
    }

    private function offline(callable $callback): void
    {
        $this->artisan('cms:initialize-contact-information')->assertSuccessful();
        $this->assertTrue(app(ContactPublication::class)->reconcile());

        $original = DB::getDefaultConnection();
        config(['database.connections.tebra_offline' => ['driver' => 'sqlite', 'database' => storage_path('offline.sqlite')]]);
        DB::setDefaultConnection('tebra_offline');
        try {
            $callback();
        } finally {
            DB::setDefaultConnection($original);
        }
    }

    private function assertPhoneFallback(): void
    {
        $this->get('/appointments')->assertOk()->assertViewHas('schedulerUrl', null)->assertSee(config('practice.phone.label'))
            ->assertDontSee(config('tebra.scheduler_url'))->assertDontSee(self::FIXTURE)->assertDontSee('<iframe', false);
        $this->get('/patient-portal')->assertOk()->assertViewHas('patientPortalUrl', null)->assertSee(config('practice.phone.href'))
            ->assertDontSee(config('tebra.portal_url'));
    }
}
