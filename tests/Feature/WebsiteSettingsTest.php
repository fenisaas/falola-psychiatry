<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsInitializers;
use App\Support\TebraIntegration;
use App\Support\WebsiteSettingsContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_imports_the_approved_site_settings_once_and_keeps_existing_content(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $home = CmsPage::query()->where('slug', 'home')->sole()->publishedRevision;
        $existing = $this->login();
        $initializers = app(CmsInitializers::class);

        $this->assertContains(WebsiteSettingsContent::SLUG, $initializers->initializeMissing());
        $this->assertSame([], $initializers->initializeMissing());

        $page = $this->page();
        $settings = app(WebsiteSettingsContent::class)->unpack($page->publishedRevision);
        $this->assertSame('Falola Psychiatry Practice', $settings['general']['name']);
        $this->assertSame(['home', 'about', 'services', 'telepsychiatry', 'office-fees-policies', 'contact'], $settings['header']['order']);
        $this->assertSame([], $settings['social']['profiles']);
        $this->assertSame(1, $page->revisions()->count());
        $this->assertModelExists($home);
        $this->assertModelExists($existing);
        $this->get('/')->assertOk()->assertSee('images/home/logo-mark-transparent.png')
            ->assertSee('All rights reserved.')->assertDontSee('aria-label="Social media"', false);
    }

    public function test_editors_can_stage_settings_but_only_owners_publish_and_stale_changes_are_rejected(): void
    {
        $this->initialize();
        $this->get(route('admin.website-settings.edit'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.website-settings.preview'))->assertRedirectToRoute('admin.login');
        $this->login();
        $this->get(route('admin.website-settings.edit', ['section' => 'branding']))->assertOk()->assertSee('Website Settings');
        [$content, $version] = $this->working();
        $content['general']['name'] = 'Local settings example <script>';

        $draft = $this->putJson(route('admin.website-settings.draft'), $this->payload($content, $version))->assertOk();
        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $draft->json('version')))->assertForbidden();
        $this->get('/')->assertOk()->assertDontSee('Local settings example');
        $this->get(route('admin.website-settings.preview'))->assertOk()->assertSee('Local settings example <script>')
            ->assertDontSee('Local settings example <script>', false)->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $this->login(owner: true);
        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $version))->assertConflict();
        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $draft->json('version')))->assertOk();
        $this->get('/contact')->assertOk()->assertSee('Local settings example <script>')->assertDontSee('Local settings example <script>', false);
        $this->assertDatabaseHas('admin_activities', ['action' => 'Published revision', 'subject' => 'Website Settings']);
    }

    public function test_navigation_and_footer_use_structured_routes_and_keep_patient_destinations(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['header']['order'] = ['contact', 'home', 'about', 'services', 'telepsychiatry', 'office-fees-policies'];
        $content['header']['links']['about']['visible'] = false;
        $content['header']['links']['contact']['label'] = 'Contact the Clinic';
        $content['header']['appointment_label'] = 'Schedule a Visit';
        $content['header']['portal_label'] = 'My Patient Portal';
        $content['footer']['links']['office-fees-policies']['label'] = 'Office Policies';
        $content['footer']['description'] = 'Local footer narrative';
        $content['footer']['heading'] = 'Practice Links';
        $content['footer']['rights'] = 'Local rights wording.';
        $content['preferences']['sticky_header'] = false;

        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $version))->assertOk();
        $response = $this->get('/')->assertOk();

        $response->assertSee('Contact the Clinic')->assertSee('Schedule a Visit')->assertSee('Local footer narrative')
            ->assertSee('Practice Links')->assertSee('Office Policies')->assertSee(now()->year.' Falola Psychiatry Practice. Local rights wording.')
            ->assertSee('href="'.route('appointments').'"', false)->assertSee(config('practice.address.full'))
            ->assertSee('relative" data-site-header', false)->assertDontSee('sticky top-0', false);
        preg_match('/<div\s+id="mobile-navigation".*?<\/header>/s', $response->getContent(), $mobile);
        $this->assertStringContainsString('Contact the Clinic', $mobile[0]);
        $this->assertStringNotContainsString('>About<', $mobile[0]);
        $this->get('/about')->assertOk();
        $this->get('/services/adhd')->assertOk();
        $this->get('/patient-portal')->assertOk();
        if ($portal = app(TebraIntegration::class)->portalUrl()) {
            $response->assertSee('My Patient Portal')->assertSee($portal);
        }
    }

    public function test_server_rejects_knobs_outside_the_supported_setting_keys_and_invalid_navigation(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['general']['APP_URL'] = 'https://wrong.example.test';
        $content['header']['order'][0] = 'external';
        $content['header']['links']['home']['url'] = 'https://wrong.example.test';

        $this->putJson(route('admin.website-settings.draft'), $this->payload($content, $version))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content.general', 'content.header.order.0', 'content.header.links.home']);
        $this->assertNull($this->page()->currentDraft);
    }

    public function test_social_profiles_require_https_and_the_selected_platform_host(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['social']['profiles'] = [
            ['platform' => 'instagram', 'url' => 'https://www.instagram.com.example.test/profile', 'label' => 'Unsafe profile', 'visible' => true],
            ['platform' => 'linkedin', 'url' => 'javascript:alert(1)', 'label' => 'Executable profile', 'visible' => false],
        ];

        $this->putJson(route('admin.website-settings.draft'), $this->payload($content, $version))
            ->assertUnprocessable()->assertJsonValidationErrors(['content.social.profiles.0.url', 'content.social.profiles.1.url']);

        $content['social']['profiles'][0] = ['platform' => 'instagram', 'url' => 'https://www.instagram.com/local-fixture/', 'label' => 'Local social profile', 'visible' => true];
        $content['social']['profiles'][1]['url'] = 'https://www.linkedin.com/company/local-fixture/';
        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $version))->assertOk();
        $this->get('/')->assertOk()->assertSee('Local social profile')->assertSee('target="_blank" rel="noopener noreferrer"', false)
            ->assertDontSee('Executable profile');
    }

    public function test_branding_uses_private_drafts_and_retains_historical_media_after_a_replacement(): void
    {
        $disk = Storage::fake('local');
        $this->initialize();
        $this->login(owner: true);
        $asset = $this->postJson(route('admin.website-settings.media.store'), [
            'image' => UploadedFile::fake()->image('square-brand.png', 420, 420), 'alt' => 'Asset default label',
        ])->assertCreated()->json('image.id');
        $media = CmsMedia::query()->findOrFail($asset);
        [$content, $version] = $this->working();
        $baseline = $this->page()->publishedRevision;
        $content['branding']['header_logo'] = ['media_id' => $asset, 'alt' => 'Local header mark'];
        $content['branding']['favicon'] = ['media_id' => $asset];
        $draft = $this->putJson(route('admin.website-settings.draft'), $this->payload($content, $version))->assertOk();
        $this->get('/')->assertDontSee('Local header mark');
        $this->get(route('cms-media.show', $asset))->assertNotFound();
        $this->get(route('admin.website-settings.preview'))->assertSee('Local header mark')->assertSee('rel="icon"', false);

        $public = $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $draft->json('version')))->assertOk();
        $id = $this->page()->publishedRevision->id;
        $this->get('/')->assertSee('alt="Local header mark"', false)->assertSee('rel="icon"', false);
        $this->get(route('cms-media.show', $asset))->assertOk();
        $this->getJson(route('admin.media.details', $asset))->assertOk()->assertJsonFragment(['section' => 'Branding · Header Logo'])->assertJsonFragment(['section' => 'Branding · Favicon']);
        $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertConflict();

        $this->post(route('admin.website-settings.restore', $baseline), ['version' => $public->json('version')])->assertRedirectToRoute('admin.website-settings.edit');
        $this->get('/')->assertSee('Local header mark');
        [$restored, $restoredVersion] = $this->working();
        $this->postJson(route('admin.website-settings.publish'), $this->payload($restored, $restoredVersion))->assertOk();
        $this->get('/')->assertDontSee('Local header mark');
        $this->get(route('cms-media.show', $asset))->assertNotFound();
        $this->get(route('admin.website-settings.preview', ['revision' => $id]))->assertOk()->assertSee('Local header mark');
        $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertConflict();
        $disk->assertExists($media->path);
    }

    public function test_favicons_require_square_png_and_missing_published_logo_files_fall_back_to_current_practice_text(): void
    {
        $disk = Storage::fake('local');
        $this->initialize();
        $this->login(owner: true);
        $id = $this->postJson(route('admin.website-settings.media.store'), [
            'image' => UploadedFile::fake()->image('wide-brand.png', 420, 220),
        ])->assertCreated()->json('image.id');
        [$content, $version] = $this->working();
        $content['branding']['favicon']['media_id'] = $id;
        $this->putJson(route('admin.website-settings.draft'), $this->payload($content, $version))
            ->assertUnprocessable()->assertJsonValidationErrors('content.branding.favicon.media_id');
        $content['branding']['favicon']['media_id'] = null;
        $content['branding']['header_logo']['media_id'] = $id;
        $content['general']['name'] = 'Current Local Brand';

        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $version))->assertOk();
        $disk->delete(CmsMedia::query()->findOrFail($id)->path);

        $this->get('/')->assertOk()->assertSee('Current Local Brand home')->assertDontSee(route('cms-media.show', $id));
        $this->get(route('cms-media.show', $id))->assertNotFound();
    }

    public function test_preview_tokens_are_bound_to_the_admin_session_and_unsafe_history_cannot_be_restored(): void
    {
        $this->initialize();
        $this->login();
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        [$content, $version] = $this->working();
        $content['general']['name'] = 'Private working settings';
        $token = $this->postJson(route('admin.website-settings.preview.store'), ['content' => $content])->assertOk()->json('url');
        $this->get($token)->assertOk()->assertSee('Private working settings');
        $this->get('/')->assertDontSee('Private working settings');
        session()->regenerate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($token)->assertNotFound();

        $page = $this->page();
        $sections = $page->publishedRevision->sections;
        $sections[4]['fields']['profiles'] = [['platform' => 'instagram', 'label' => 'Unsafe historical profile', 'url' => 'https://different-domain.example.test', 'visible' => true]];
        $page->publishedRevision->forceFill(['sections' => $sections])->save();
        $this->from(route('admin.website-settings.history'))->post(route('admin.website-settings.restore', $page->publishedRevision), ['version' => $version])
            ->assertSessionHasErrors('content.social.profiles.0.url');
        $this->assertNull($page->fresh()->currentDraft);
    }

    public function test_static_routes_keep_patient_access_during_database_outage_and_settings_incompletion(): void
    {
        $this->initialize();
        $this->login(owner: true);
        [$content, $version] = $this->working();
        $content['general']['name'] = 'Last published branding fixture';
        $this->postJson(route('admin.website-settings.publish'), $this->payload($content, $version))->assertOk();
        $this->get('/contact')->assertOk()->assertSee('Last published branding fixture');
        $connection = DB::getDefaultConnection();
        config(['database.connections.offline' => ['driver' => 'sqlite', 'database' => storage_path('settings-outage.sqlite')]]);
        DB::setDefaultConnection('offline');

        try {
            foreach (['/contact', '/appointments', '/patient-portal'] as $route) {
                $this->get($route)->assertServiceUnavailable()->assertSee('Some site links and branding are temporarily unavailable')
                    ->assertDontSee('Last published branding fixture')->assertDontSee('SQLSTATE')->assertCookieMissing(config('session.cookie'));
            }
            $this->get('/')->assertServiceUnavailable()->assertDontSee('Last published branding fixture');
            $this->get('/live')->assertOk();
        } finally {
            DB::setDefaultConnection($connection);
        }

        $this->page()->publishedRevision->forceFill(['status' => 'archived'])->save();
        $this->get('/contact')->assertOk()->assertSee('Some site links and branding are temporarily unavailable');
        $this->get('/')->assertServiceUnavailable();
    }

    private function initialize(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->artisan('cms:initialize-website-settings')->assertSuccessful();
    }

    private function page(): CmsPage
    {
        return CmsPage::query()->where('slug', WebsiteSettingsContent::SLUG)->sole();
    }

    private function working(): array
    {
        $page = $this->page();
        $revision = $page->currentDraft ?? $page->publishedRevision;

        return [app(WebsiteSettingsContent::class)->unpack($revision), $revision->version()];
    }

    private function payload(array $content, string $version): array
    {
        return compact('content', 'version');
    }

    private function login(bool $owner = false): Administrator
    {
        $actor = ($owner ? Administrator::factory()->owner() : Administrator::factory())->create();
        $this->actingAs($actor, 'admin')->withSession(['admin.session_version' => $actor->session_version]);

        return $actor;
    }
}
