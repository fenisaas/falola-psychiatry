<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsInitializers;
use App\Support\IndividualServiceContent;
use App\Support\ServicePageCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IndividualServiceCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_initializes_all_existing_services_from_the_public_catalog_once(): void
    {
        $registry = app(CmsInitializers::class);
        $slugs = ServicePageCatalog::slugs();
        $this->assertSame(array_keys(config('cms.initializers')), $registry->initializeMissing());

        foreach ($slugs as $slug) {
            $catalog = ServicePageCatalog::find($slug);
            $revision = $this->page($slug)->publishedRevision;
            $this->assertSame(1, $revision->number);
            $this->get(route('services.show', ['service' => $slug]))
                ->assertOk()->assertSee($catalog['hero_summary'])->assertSee($catalog['introduction'])
                ->assertSee(asset('images/services/details/'.$catalog['hero_image']))
                ->assertSee(route('appointments'));
        }

        $this->assertSame([], $registry->initializeMissing());
        $this->assertDatabaseCount('cms_pages', count(config('cms.initializers')));
        $this->assertDatabaseCount('cms_revisions', count(config('cms.initializers')));
        $this->get('/services/stress-management')->assertNotFound();
    }

    public function test_navigation_contains_the_existing_services_and_requires_an_administrator(): void
    {
        $this->initialize('adhd', 'trauma');
        $this->get(route('admin.service.edit', ['service' => 'adhd']))->assertRedirectToRoute('admin.login');
        $this->login(Administrator::factory()->create());

        $this->get(route('admin.services.individual'))->assertRedirectToRoute('admin.service.edit', ['service' => 'adhd']);
        $this->get(route('admin.service.edit', ['service' => 'trauma', 'workspace' => 'media']))
            ->assertOk()->assertSee('All Services (10)')->assertSee('Search services')
            ->assertSee('ADHD')->assertSee('Trauma')->assertSee('Academic Coaching')->assertDontSee('Stress Management')
            ->assertSee('View Live Page')->assertSee('data-workspace="media"', false);
        $this->get(route('admin.services.individual'))->assertRedirectToRoute('admin.service.edit', ['service' => 'trauma']);
        $this->get(route('admin.services.index'))->assertOk()->assertViewHas('managementState', fn (array $state): bool => $state['cards']['trauma']['editorUrl'] === route('admin.service.edit', ['service' => 'trauma']));
        $this->get('/admin/services/individual/stress-management')->assertNotFound();
    }

    public function test_editors_can_only_save_and_preview_the_selected_service_and_stale_edits_are_rejected(): void
    {
        $this->initialize('adhd', 'anxiety');
        $editor = Administrator::factory()->create();
        $this->login($editor);
        $revision = $this->page('adhd')->publishedRevision;
        $content = $this->content('adhd', $revision);
        $content['hero']['summary'] = 'ADHD private draft fixture';
        $parameters = ['service' => 'adhd'];

        $this->postJson(route('admin.service.publish', $parameters), ['content' => $content, 'version' => $revision->version()])->assertForbidden();
        $saved = $this->putJson(route('admin.service.draft', $parameters), ['content' => $content, 'version' => $revision->version()])
            ->assertOk()->assertJsonPath('status', 'draft');
        $this->putJson(route('admin.service.draft', $parameters), ['content' => $content, 'version' => $revision->version()])->assertConflict();
        $this->assertNull($this->page('anxiety')->currentDraft);
        $this->get('/services/adhd')->assertOk()->assertDontSee('ADHD private draft fixture');
        $this->get(route('admin.service.preview', $parameters))
            ->assertOk()->assertSee('ADHD private draft fixture')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get(route('admin.service.preview', ['service' => 'anxiety', 'revision' => $revision->id]))->assertNotFound();
        $this->post(route('admin.service.restore', ['service' => 'anxiety', 'revision' => $revision->id]), [
            'version' => $this->page('anxiety')->publishedRevision->version(),
        ])->assertNotFound();
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $editor->id, 'action' => 'Saved draft', 'subject' => 'ADHD']);
        $this->assertSame($this->page('adhd')->currentDraft->version(), $saved->json('version'));
    }

    public function test_unsaved_preview_is_scoped_to_the_current_service_and_session(): void
    {
        $this->initialize('adhd', 'anxiety');
        $this->login(Administrator::factory()->create());
        $parameters = ['service' => 'adhd'];
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $content = $this->content('adhd', $this->page('adhd')->publishedRevision);
        $content['overview']['heading'] = 'Unsaved service preview fixture';

        $url = $this->postJson(route('admin.service.preview.store', $parameters), ['content' => $content])->assertOk()->json('url');
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->get($url)->assertOk()->assertSee('Unsaved service preview fixture');
        $this->get(route('admin.service.preview', ['service' => 'anxiety'] + $query))->assertNotFound();
        $this->get('/services/adhd')->assertDontSee('Unsaved service preview fixture');
        $this->assertNull($this->page('adhd')->currentDraft);

        session()->regenerate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($url)->assertNotFound();
    }

    public function test_publishing_a_service_updates_shared_cards_and_preserves_other_drafts_and_the_previous_revision(): void
    {
        Storage::fake('local');
        $this->initialize('adhd', 'anxiety');
        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        $previous = $this->page('adhd')->publishedRevision;
        $other = $this->page('anxiety')->publishedRevision;
        $otherContent = $this->content('anxiety', $other);
        $otherContent['hero']['summary'] = 'Independent unpublished summary';
        $this->putJson(route('admin.service.draft', ['service' => 'anxiety']), ['content' => $otherContent, 'version' => $other->version()])->assertOk();

        $parameters = ['service' => 'adhd'];
        $media = $this->postJson(route('admin.service.media.store', $parameters), [
            'image' => UploadedFile::fake()->image('local-thumbnail.jpg', 640, 420),
            'alt' => 'Shared thumbnail fixture',
        ])->assertCreated()->json('image.id');
        $content = $this->content('adhd', $previous);
        $content['hero']['name'] = 'ADHD title fixture';
        $content['hero']['image'] = ['media_id' => $media, 'alt' => 'Service hero fixture'];
        $content['hero']['position_x'] = 77;
        $content['listing']['image'] = ['media_id' => $media, 'alt' => 'Shared thumbnail fixture'];
        $this->get(route('cms-media.show', $media))->assertNotFound();
        $this->get('/services')->assertDontSee('ADHD title fixture');

        $published = $this->postJson(route('admin.service.publish', $parameters), ['content' => $content, 'version' => $previous->version()])
            ->assertOk()->assertJsonPath('status', 'published');
        $this->get('/services/adhd')->assertSee('ADHD title fixture')->assertSee('Service hero fixture')->assertSee('object-position: 77%', false);
        foreach (['/', '/services'] as $listing) {
            $this->get($listing)->assertSee('ADHD title fixture')->assertSee('Shared thumbnail fixture')->assertSee(route('cms-media.show', $media));
        }
        $this->get(route('cms-media.show', $media))->assertOk();
        $this->get('/services/anxiety')->assertDontSee('Independent unpublished summary');
        $this->assertSame($other->id, $this->page('anxiety')->publishedRevision->id);
        $this->assertNotNull($this->page('anxiety')->currentDraft);
        $this->assertSame('archived', $previous->fresh()->status);

        $this->post(route('admin.service.restore', $parameters + ['revision' => $previous->id]), ['version' => $published->json('version')])
            ->assertRedirectToRoute('admin.service.edit', $parameters + ['workspace' => 'history']);
        $this->assertEquals($previous->sections, $this->page('adhd')->currentDraft->sections);
        $this->get('/services/adhd')->assertSee('ADHD title fixture');
        $this->get(route('admin.service.edit', $parameters + ['workspace' => 'history']))->assertSee('Revision History')->assertSee('Restore as Draft');
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $owner->id, 'action' => 'Restored revision 1 as a draft', 'subject' => 'ADHD']);
        $image = CmsMedia::query()->findOrFail($media);
        Storage::disk('local')->delete($image->path);
        $this->get(route('cms-media.show', $media))->assertNotFound();
        $this->get('/services/adhd')->assertOk()->assertSee('ADHD title fixture');
    }

    public function test_publishing_validates_seo_and_approved_links_and_renders_text_as_text(): void
    {
        $this->initialize('adhd');
        $this->login(Administrator::factory()->owner()->create());
        $revision = $this->page('adhd')->publishedRevision;
        $content = $this->content('adhd', $revision);
        $content['seo']['title'] = str_repeat('x', 121);
        $approved = $content['education']['sources'][0]['url'];
        $content['education']['sources'][0]['url'] = 'https://example.test/unapproved';
        $parameters = ['service' => 'adhd'];

        $this->postJson(route('admin.service.publish', $parameters), ['content' => $content, 'version' => $revision->version()])
            ->assertUnprocessable()->assertJsonValidationErrors(['content.seo.title', 'content.education.sources.0.url']);

        $content['seo'] = ['title' => 'Service SEO fixture', 'description' => 'Edited metadata fixture.'];
        $content['education']['sources'][0]['url'] = $approved;
        $content['overview']['body'] = '<b>Plain text fixture</b>';
        $this->postJson(route('admin.service.publish', $parameters), ['content' => $content, 'version' => $revision->version()])->assertOk();
        $this->get('/services/adhd')->assertOk()->assertSee('Service SEO fixture')
            ->assertSee('Edited metadata fixture.')->assertSee('<b>Plain text fixture</b>')
            ->assertDontSee('<b>Plain text fixture</b>', false)
            ->assertSee('rel="canonical" href="'.route('services.show', $parameters).'"', false);
    }

    private function initialize(string ...$slugs): void
    {
        foreach ($slugs as $slug) {
            $this->artisan('cms:initialize-individual-service', ['service' => $slug])->assertSuccessful();
        }
    }

    private function page(string $slug): CmsPage
    {
        return CmsPage::query()->where('slug', IndividualServiceContent::pageSlug($slug))->firstOrFail();
    }

    private function content(string $slug, CmsRevision $revision): array
    {
        return new IndividualServiceContent($slug)->unpack($revision);
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
