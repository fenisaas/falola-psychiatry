<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\HomepageContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_initialization_preserves_the_full_public_markup_and_is_idempotent(): void
    {
        $before = $this->get(route('home'))->assertOk()
            ->assertSee('images/home/service-bipolar.jpg')->getContent();
        $revision = $this->initialize();
        $mediaCount = CmsMedia::query()->count();

        $this->artisan('cms:initialize-homepage')->assertSuccessful();

        $this->assertDatabaseCount('cms_pages', 1);
        $this->assertDatabaseCount('cms_revisions', 1);
        $this->assertDatabaseCount('cms_media', $mediaCount);
        $this->assertSame('published', $revision->status);
        $this->assertNotNull($revision->published_at);
        $this->assertSame(7, $revision->media()->count());
        $after = $this->get(route('home'))->assertOk()->getContent();
        $this->assertSame(strstr($before, '<main'), strstr($after, '<main'));
        $this->assertDatabaseHas('admin_activities', [
            'action' => 'Initialized published content', 'actor_name' => 'Artisan', 'publication_status' => 'published',
        ]);
    }

    public function test_admin_routes_require_a_current_admin_session(): void
    {
        foreach (['edit', 'preview', 'history', 'media.index'] as $name) {
            $this->get(route('admin.homepage.'.$name))->assertRedirectToRoute('admin.login');
        }

        $this->putJson(route('admin.homepage.draft'), [])->assertUnauthorized();
        $this->postJson(route('admin.homepage.publish'), [])->assertUnauthorized();
        $this->postJson(route('admin.homepage.preview.store'), [])->assertUnauthorized();
        $this->postJson(route('admin.homepage.media.store'), [])->assertUnauthorized();
    }

    public function test_editor_sees_the_editor_and_can_save_drafts_but_cannot_publish(): void
    {
        $initial = $this->initialize();
        $editor = Administrator::factory()->create();
        $this->login($editor);

        $this->get(route('admin.homepage.edit'))->assertOk()
            ->assertSee('Hero Section')->assertSee('Appointment CTA')->assertDontSee('Publish Changes');
        $this->get(route('admin.homepage.history'))->assertOk()->assertSee('Revision 1');

        $content = $this->content($initial);
        $content['hero']['heading'] = 'Homepage copy for review';
        $draft = $this->putJson(route('admin.homepage.draft'), [
            'content' => $content, 'version' => $initial->version(),
        ])->assertOk()->assertJsonPath('status', 'draft');

        $this->postJson(route('admin.homepage.publish'), [
            'content' => $content, 'version' => $draft->json('version'),
        ])->assertForbidden();

        $this->get(route('home'))->assertOk()
            ->assertSee($this->content($initial)['hero']['heading'])
            ->assertDontSee('Homepage copy for review');
        $this->get(route('admin.homepage.preview'))->assertOk()
            ->assertSee('Homepage copy for review')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeaderContains('Content-Security-Policy', 'sandbox allow-same-origin')
            ->assertDontSee('Google Map showing Falola Psychiatry Practice')
            ->assertDontSee('resources/js/app.js');
        $this->get(route('admin.preview'))->assertOk()->assertDontSee('Homepage copy for review');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Saved draft by '.$editor->name)
            ->assertSee('CMS published')->assertSee(route('admin.homepage.edit'), escape: false);
    }

    public function test_working_preview_is_session_scoped_and_does_not_write_a_revision(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $content = $this->content($initial);
        $content['hero']['heading'] = '<script>alert(1)</script> Unsaved edit';

        $url = $this->postJson(route('admin.homepage.preview.store'), ['content' => $content])->assertOk()->json('url');
        $this->get($url)->assertOk()->assertSee($content['hero']['heading'])->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('admin.homepage.preview'))->assertOk()->assertDontSee('Unsaved edit');
        $this->get(route('home'))->assertOk()->assertDontSee('Unsaved edit');
        $this->assertDatabaseCount('cms_revisions', 1);

        $this->app['session']->driver()->migrate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($url)->assertNotFound();
    }

    public function test_working_previews_expire(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $url = $this->postJson(route('admin.homepage.preview.store'), ['content' => $this->content($initial)])->assertOk()->json('url');
        $this->get($url)->assertOk();

        $this->travel(16)->minutes();

        $this->get($url)->assertNotFound();
    }

    public function test_draft_updates_preserve_the_previous_snapshot_and_allow_incomplete_work(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->create());
        $content = $this->content($initial);
        $content['hero']['heading'] = 'First editor change';
        $first = $this->putJson(route('admin.homepage.draft'), ['version' => $initial->version(), 'content' => $content])
            ->assertOk()->assertJsonPath('number', 2);

        $content['hero']['heading'] = '';
        $content['hero']['images'] = [];
        $second = $this->putJson(route('admin.homepage.draft'), [
            'version' => $first->json('version'), 'content' => $content,
        ])->assertOk()->assertJsonPath('number', 3);

        $page = CmsPage::query()->sole();
        $archived = $page->revisions()->where('number', 2)->sole();
        $this->assertSame('archived', $archived->status);
        $this->assertSame('First editor change', $this->content($archived)['hero']['heading']);
        $this->assertSame($second->json('version'), $page->currentDraft()->firstOrFail()->version());
        $this->assertTrue($page->publishedRevision()->firstOrFail()->is($initial));
    }

    public function test_owner_publishes_a_saved_draft_and_initialization_does_not_overwrite_it(): void
    {
        $initial = $this->initialize();
        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        $content = $this->content($initial);
        $content['hero']['heading'] = 'Published test heading';
        $content['hero']['secondary_visible'] = false;
        $content['services']['visible'] = false;
        $content['testimonials']['autoplay'] = false;
        $content['testimonials']['interval'] = 8000;
        $content['appointment']['visible'] = true;

        $draft = $this->putJson(route('admin.homepage.draft'), ['content' => $content, 'version' => $initial->version()])->assertOk();
        $this->postJson(route('admin.homepage.publish'), [
            'content' => $content, 'version' => $draft->json('version'),
        ])->assertOk()->assertJsonPath('status', 'published')->assertJsonPath('number', 2);

        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->assertDatabaseCount('cms_revisions', 2);
        $this->assertDatabaseHas('cms_revisions', ['number' => 2, 'published_by' => $owner->id, 'status' => 'published']);
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $owner->id, 'action' => 'Published revision', 'publication_status' => 'published']);
        $this->assertSame('archived', $initial->refresh()->status);

        $this->get(route('home'))->assertOk()->assertSee('Published test heading')
            ->assertDontSee('Explore Our Services')->assertDontSee('Comprehensive Psychiatric Services')
            ->assertSee('autoplayPaused: true', false)->assertSee('}, 8000);', false)
            ->assertSee('id="homepage-appointment"', false)
            ->assertSee('href="'.route('appointments').'"', false)->assertSee('href="'.route('contact').'"', false)
            ->assertSee('https://portal.kareo.com/pp-webapp/app/new/login', false);
    }

    public function test_publication_rejects_invalid_or_incomplete_configuration_atomically(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        $content = $this->content($initial);
        $content['hero']['images'] = [];
        $content['hero']['heading'] = '';
        $content['insurance']['disclaimer'] = 'No insurance verification required.';
        $content['telepsychiatry']['description'] = 'Unreviewed location text.';
        $content['testimonials']['interval'] = 120;
        $content['introduction']['button_route'] = 'javascript:alert(1)';

        $this->postJson(route('admin.homepage.publish'), ['content' => $content, 'version' => $initial->version()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content.hero.images', 'content.hero.heading', 'content.testimonials.interval', 'content.introduction.button_route']);

        $content['hero'] = $this->content($initial)['hero'];
        $content['testimonials'] = $this->content($initial)['testimonials'];
        $content['introduction'] = $this->content($initial)['introduction'];

        $this->postJson(route('admin.homepage.publish'), ['content' => $content, 'version' => $initial->version()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['content.insurance.disclaimer', 'content.telepsychiatry.description']);
        $this->assertDatabaseCount('cms_revisions', 1);
        $this->assertSame('published', $initial->refresh()->status);
        $this->assertDatabaseMissing('admin_activities', ['action' => 'Published revision']);
    }

    public function test_a_stale_editor_cannot_overwrite_a_draft_or_publish_after_another_admin(): void
    {
        $initial = $this->initialize();
        $owner = Administrator::factory()->owner()->create();
        $editor = Administrator::factory()->create();

        $this->login($editor);
        $content = $this->content($initial);
        $content['hero']['heading'] = 'Editor saved first';
        $draft = $this->putJson(route('admin.homepage.draft'), [
            'content' => $content, 'version' => $initial->version(),
        ])->assertOk();

        $this->login($owner);
        $this->putJson(route('admin.homepage.draft'), ['content' => $content, 'version' => $initial->version()])
            ->assertConflict()->assertJsonValidationErrors('version');

        $this->postJson(route('admin.homepage.publish'), ['content' => $content, 'version' => $draft->json('version')])->assertOk();
        $this->postJson(route('admin.homepage.publish'), ['content' => $content, 'version' => $draft->json('version')])
            ->assertConflict()->assertJsonValidationErrors('version');

        $this->assertDatabaseCount('cms_revisions', 2);
    }

    public function test_restore_reuses_a_retained_revision_as_a_draft_and_leaves_the_current_publication_live(): void
    {
        $initial = $this->initialize();
        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        $content = $this->content($initial);
        $content['hero']['heading'] = 'Still the live heading';
        $live = $this->postJson(route('admin.homepage.publish'), [
            'content' => $content, 'version' => $initial->version(),
        ])->assertOk();

        $this->get(route('admin.homepage.history'))->assertOk()->assertSeeInOrder(['Revision 2', 'Published', 'Revision 1', 'Archived']);
        $this->post(route('admin.homepage.restore', $initial), ['version' => $live->json('version')])
            ->assertRedirectToRoute('admin.homepage.edit');

        $draft = CmsPage::query()->sole()->currentDraft()->firstOrFail();
        $this->assertSame($initial->id, $draft->restored_from_id);
        $this->assertSame($initial->sections, $draft->sections);
        $this->get(route('home'))->assertOk()->assertSee('Still the live heading');
        $this->get(route('admin.homepage.preview'))->assertOk()->assertDontSee('Still the live heading');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Restored revision 1 as a draft', 'publication_status' => 'draft']);
    }

    public function test_shared_office_details_come_from_contact_cms_and_insurance_from_central_configuration(): void
    {
        $initial = $this->initialize();
        config(['practice.insurance_providers' => ['Example shared provider']]);
        $this->artisan('cms:initialize-contact-information')->assertSuccessful();
        $contact = CmsPage::query()->where('slug', 'contact-information')->sole()->publishedRevision;
        $sections = $contact->sections;
        $sections[1]['fields']['street'] = 'Centralized test address';
        $sections[3]['fields']['confirmed_address'] = 'Centralized test address Suite 114-A, Trussville, AL 35235';
        $contact->forceFill(['sections' => $sections])->save();

        $this->assertArrayNotHasKey('providers', $this->content($initial)['insurance']);
        $this->assertArrayNotHasKey('address', $this->content($initial)['office']);
        $this->get(route('home'))->assertOk()->assertSee('Centralized test address')->assertSee('Example shared provider');
    }

    private function initialize(): CmsRevision
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();

        return CmsPage::query()->sole()->publishedRevision()->firstOrFail();
    }

    /** @return array<string, array<string, mixed>> */
    private function content(CmsRevision $revision): array
    {
        return app(HomepageContent::class)->unpack($revision);
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
