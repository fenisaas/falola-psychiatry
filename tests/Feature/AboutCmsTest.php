<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\AboutContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AboutCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_initialization_is_idempotent_and_preserves_the_public_page_and_homepage(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $homepage = CmsPage::query()->where('slug', 'home')->firstOrFail()->publishedRevision;
        $before = $this->get(route('about'))->assertOk()->getContent();
        $revision = $this->initialize();
        $mediaCount = CmsMedia::query()->count();

        $this->artisan('cms:initialize-about')->expectsOutput('About page revisions already exist.')->assertSuccessful();

        $this->assertDatabaseCount('cms_pages', 2);
        $this->assertDatabaseCount('cms_revisions', 2);
        $this->assertDatabaseCount('cms_media', $mediaCount);
        $this->assertSame($homepage->sections, $homepage->fresh()->sections);
        $this->assertSame(3, $revision->media()->count());
        $after = $this->get(route('about'))->assertOk()
            ->assertSee('images/about/dr-falola-candid.jpg')
            ->assertSee('images/about/dr-falola-professional.jpg')
            ->assertSee('images/home/appointment-office.webp')
            ->assertSee('Current and Past Appointments')->getContent();
        $this->assertSame(strstr($before, '<main'), strstr($after, '<main'));
    }

    public function test_guests_cannot_access_the_about_editor_or_its_endpoints(): void
    {
        foreach (['edit', 'preview', 'history', 'media.index'] as $endpoint) {
            $this->get(route('admin.about.'.$endpoint))->assertRedirectToRoute('admin.login');
        }

        $this->putJson(route('admin.about.draft'))->assertUnauthorized();
        $this->postJson(route('admin.about.publish'))->assertUnauthorized();
        $this->postJson(route('admin.about.preview.store'))->assertUnauthorized();
        $this->postJson(route('admin.about.restore', 1))->assertUnauthorized();
        $this->postJson(route('admin.about.media.store'))->assertUnauthorized();
    }

    public function test_editor_can_save_and_restore_drafts_but_cannot_publish(): void
    {
        $initial = $this->initialize();
        $editor = Administrator::factory()->create();
        $this->login($editor);

        $this->get(route('admin.about.edit'))->assertOk()->assertSee('Edit About the Practice')
            ->assertSee('Professional Biography')->assertSee('Appointments and Recognition')->assertDontSee('Publish Changes');

        $content = $this->content($initial);
        $content['introduction']['heading'] = 'About page draft heading';
        $draft = $this->putJson(route('admin.about.draft'), [
            'version' => $initial->version(), 'content' => $content,
        ])->assertOk()->assertJsonPath('status', 'draft');

        $this->get(route('about'))->assertOk()->assertDontSee('About page draft heading');
        $this->get(route('admin.about.preview'))->assertOk()->assertSee('About page draft heading');
        $this->get(route('admin.about.history'))->assertOk()->assertSee('Revision 1')->assertSee('Revision 2');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Saved draft by '.$editor->name)->assertSee('About the Practice');
        $this->postJson(route('admin.about.publish'), [
            'version' => $draft->json('version'), 'content' => $content,
        ])->assertForbidden();

        $this->post(route('admin.about.restore', $initial), [
            'version' => $draft->json('version'),
        ])->assertRedirectToRoute('admin.about.edit');
        $page = CmsPage::query()->findOrFail($initial->cms_page_id);
        $this->assertSame($initial->sections, $page->currentDraft->sections);
        $this->assertSame($initial->id, $page->publishedRevision->id);
    }

    public function test_unsaved_preview_is_isolated_from_other_pages_and_sessions_and_escapes_formatted_content(): void
    {
        $initial = $this->initialize();
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $homepage = CmsPage::query()->where('slug', 'home')->firstOrFail()->publishedRevision;
        $this->login(Administrator::factory()->create());
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());

        $content = $this->content($initial);
        $content['biography']['paragraphs'][0] = ['text' => '<script>Unsaved biography</script>', 'style' => 'emphasis'];
        $url = $this->postJson(route('admin.about.preview.store'), ['content' => $content])->assertOk()->json('url');
        $this->get($url)->assertOk()
            ->assertHeaderContains('Content-Security-Policy', 'sandbox allow-same-origin')
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<em>&lt;script&gt;Unsaved biography&lt;/script&gt;</em>', false)
            ->assertDontSee('<script', false);
        $this->get(route('about'))->assertOk()->assertDontSee('Unsaved biography');
        $this->get(route('admin.about.preview'))->assertOk()->assertDontSee('Unsaved biography');
        $this->get(str_replace('/about/', '/homepage/', $url))->assertNotFound();
        $this->get(route('admin.about.preview', ['revision' => $homepage->id]))->assertNotFound();
        $this->post(route('admin.about.restore', $homepage), ['version' => $initial->version()])->assertNotFound();
        $this->assertDatabaseCount('cms_revisions', 2);

        $this->app['session']->driver()->migrate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($url)->assertNotFound();
    }

    public function test_publication_validates_the_complete_page_and_rejects_unsafe_links(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());

        foreach (['http://example.com/publications', 'javascript:alert(1)', 'https://elsewhere.test@example.com/publications'] as $url) {
            $content = $this->content($initial);
            $content['publications']['links'][0]['url'] = $url;
            $this->postJson(route('admin.about.publish'), ['version' => $initial->version(), 'content' => $content])
                ->assertUnprocessable()->assertJsonValidationErrors('content.publications.links.0.url');
        }

        $content = $this->content($initial);
        $content['education']['entries'][0]['institution'] = '';
        $content['biography']['paragraphs'][0]['html'] = '<iframe>';
        $content['introduction']['image']['alt'] = '';
        $content['introduction']['position_x'] = 101;
        $this->postJson(route('admin.about.publish'), ['version' => $initial->version(), 'content' => $content])
            ->assertUnprocessable()->assertJsonValidationErrors(['content.education.entries.0.institution', 'content.biography.paragraphs.0', 'content.introduction.position_x']);

        $content = $this->content($initial);
        $content['introduction']['image']['alt'] = '';
        $this->postJson(route('admin.about.publish'), ['version' => $initial->version(), 'content' => $content])
            ->assertUnprocessable()->assertJsonValidationErrors('content.introduction.image.alt');
        $this->assertDatabaseCount('cms_revisions', 1);
    }

    public function test_owner_can_publish_changes_and_stale_requests_cannot_replace_them(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        $content = $this->content($initial);
        $content['appointment']['visible'] = false;
        $content['recognition']['accordion_visible'] = false;
        $content['publications']['links'] = array_reverse($content['publications']['links']);
        $content['education']['entries'][0]['title'] = 'Revised training entry';

        $published = $this->postJson(route('admin.about.publish'), ['version' => $initial->version(), 'content' => $content])
            ->assertOk()->assertJsonPath('status', 'published')->assertJsonPath('number', 2);
        $this->get(route('about'))->assertOk()
            ->assertSee('Revised training entry')
            ->assertSeeInOrder(['In the News', 'View Publications'])
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertDontSee('Current and Past Appointments')
            ->assertDontSee('id="about-appointment"', false);

        $this->putJson(route('admin.about.draft'), ['version' => $initial->version(), 'content' => $this->content($initial)])
            ->assertConflict();
        $this->postJson(route('admin.about.publish'), ['version' => $initial->version(), 'content' => $this->content($initial)])
            ->assertConflict();
        $this->assertSame($published->json('version'), CmsPage::query()->findOrFail($initial->cms_page_id)->publishedRevision->version());
        $this->assertDatabaseHas('admin_activities', ['action' => 'Published revision', 'subject' => 'About the Practice', 'publication_status' => 'published']);
    }

    public function test_uploaded_replacement_is_private_until_published_and_old_revisions_retain_their_images(): void
    {
        Storage::fake(config('cms.media_disk'));
        $initial = $this->initialize();
        $this->login(Administrator::factory()->create());

        $this->getJson(route('admin.about.media.index', ['search' => 'dr-falola-candid']))->assertOk()
            ->assertJsonPath('data.0.name', 'dr-falola-candid.jpg');
        $id = $this->postJson(route('admin.about.media.store'), [
            'image' => UploadedFile::fake()->image('alternative-portrait.jpg', 360, 480),
            'alt' => 'An alternate photograph for review',
        ])->assertCreated()->json('image.id');

        $media = CmsMedia::query()->findOrFail($id);
        $this->get(route('cms-media.show', $media))->assertNotFound();
        $this->get(route('admin.about.media.show', $media))->assertOk();

        $content = $this->content($initial);
        $content['introduction']['image'] = ['media_id' => $media->id, 'alt' => 'An alternate photograph for review'];
        $draft = $this->putJson(route('admin.about.draft'), ['version' => $initial->version(), 'content' => $content])->assertOk();
        $this->get(route('about'))->assertOk()->assertSee('images/about/dr-falola-candid.jpg')->assertDontSee('An alternate photograph for review');
        $this->get(route('admin.about.preview'))->assertOk()->assertSee('An alternate photograph for review');
        $this->artisan('cms:initialize-about')->assertSuccessful();
        $this->assertSame($draft->json('version'), CmsPage::query()->findOrFail($initial->cms_page_id)->currentDraft->version());

        $this->login(Administrator::factory()->owner()->create());
        $this->postJson(route('admin.about.publish'), ['version' => $draft->json('version'), 'content' => $content])->assertOk();
        $this->get(route('about'))->assertOk()->assertSee('An alternate photograph for review');
        $this->get(route('cms-media.show', $media))->assertOk();
        $this->get(route('admin.about.preview', ['revision' => $initial->id]))->assertOk()->assertSee('images/about/dr-falola-candid.jpg');
    }

    private function initialize(): CmsRevision
    {
        $this->artisan('cms:initialize-about')->assertSuccessful();

        return CmsPage::query()->where('slug', 'about')->firstOrFail()->publishedRevision;
    }

    private function content(CmsRevision $revision): array
    {
        return app(AboutContent::class)->unpack($revision);
    }

    private function login(Administrator $admin): void
    {
        $this->actingAs($admin, 'admin')->withSession(['admin.session_version' => $admin->session_version]);
    }
}
