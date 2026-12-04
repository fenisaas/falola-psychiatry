<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\ServicePageCatalog;
use App\Support\ServicesContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServicesCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_initialization_preserves_public_content_and_registers_every_existing_service_once(): void
    {
        $this->login(Administrator::factory()->create());
        $this->get(route('admin.services.index'))->assertOk()
            ->assertSee('Public · CMS setup needed')
            ->assertViewHas('completion', 25)
            ->assertViewHas('publishedCount', 10);
        $this->get(route('admin.services.edit'))->assertOk()->assertSee('php artisan cms:initialize-services');
        $before = $this->get(route('services.index'))->assertOk()->getContent();
        $homeBefore = $this->get(route('home'))->assertOk()->getContent();

        $initial = $this->initialize();
        $mediaCount = CmsMedia::query()->count();
        $this->artisan('cms:initialize-services')->expectsOutput('Services overview revisions already exist.')->assertSuccessful();

        $this->assertDatabaseCount('cms_pages', 1);
        $this->assertDatabaseCount('cms_revisions', 1);
        $this->assertDatabaseCount('cms_media', $mediaCount);
        $this->assertNull($initial->created_by);
        $this->assertSame(3, $initial->media()->count());
        $this->assertSame(ServicePageCatalog::slugs(), $this->content($initial)['listing']['order']);
        $this->assertSame(strstr($before, '<main'), strstr($this->get(route('services.index'))->assertOk()->getContent(), '<main'));
        $this->assertSame(strstr($homeBefore, '<main'), strstr($this->get(route('home'))->assertOk()->getContent(), '<main'));

        foreach (ServicePageCatalog::slugs() as $slug) {
            $this->get(route('services.show', $slug))->assertOk();
        }

        $this->get(route('admin.services.index'))->assertOk()
            ->assertViewHas('completion', 100)
            ->assertViewHas('managementState', fn (array $state): bool => collect($state['cards'])->every(fn (array $card): bool => $card['date'] === null && $card['actor'] === null));
    }

    public function test_services_management_preview_and_writes_require_administrator_permissions(): void
    {
        foreach (['index', 'edit', 'history', 'preview', 'published-preview', 'media.index'] as $endpoint) {
            $this->get(route('admin.services.'.$endpoint))->assertRedirectToRoute('admin.login');
        }

        $this->putJson(route('admin.services.draft'))->assertUnauthorized();
        $this->postJson(route('admin.services.publish'))->assertUnauthorized();
        $this->postJson(route('admin.services.preview.store'))->assertUnauthorized();
        $this->postJson(route('admin.services.restore', 1))->assertUnauthorized();

        $this->initialize();
        $this->login(Administrator::factory()->create());
        $this->get(route('admin.services.edit'))->assertOk()
            ->assertSee('Edit Services Overview')
            ->assertSee('Service Order and Card Details')
            ->assertDontSee('Publish Changes');
    }

    public function test_order_and_listing_metadata_stay_private_until_the_owner_publishes(): void
    {
        $initial = $this->initialize();
        $editor = Administrator::factory()->create();
        $this->login($editor);
        $content = $this->content($initial);
        $content['listing']['order'] = array_reverse($content['listing']['order']);
        $content['listing']['metadata']['academic-coaching']['summary'] = 'A listing summary under editorial review.';
        $content['listing']['metadata']['academic-coaching']['alt'] = 'An academic coaching photograph for review.';
        $draft = $this->putJson(route('admin.services.draft'), [
            'version' => $initial->version(), 'content' => $content,
        ])->assertOk()->assertJsonPath('status', 'draft');
        $this->postJson(route('admin.services.publish'), [
            'version' => $draft->json('version'), 'content' => $content,
        ])->assertForbidden();

        $originalOrder = [route('services.show', 'adhd'), route('services.show', 'academic-coaching')];
        $changedOrder = array_reverse($originalOrder);
        $this->get(route('services.index'))->assertOk()->assertSeeInOrder($originalOrder, false)
            ->assertDontSee('A listing summary under editorial review.');
        $this->get(route('home'))->assertOk()->assertSeeInOrder($originalOrder, false);
        $this->get(route('admin.services.published-preview'))->assertOk()->assertSeeInOrder($originalOrder, false)
            ->assertHeaderContains('Content-Security-Policy', 'sandbox allow-same-origin')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get(route('admin.services.preview'))->assertOk()->assertSeeInOrder($changedOrder, false)
            ->assertSee('A listing summary under editorial review.')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->artisan('cms:initialize-services')->assertSuccessful();
        $this->assertSame($draft->json('version'), $this->page()->currentDraft->version());

        $this->login(Administrator::factory()->owner()->create());
        $this->postJson(route('admin.services.publish'), [
            'version' => $draft->json('version'), 'content' => $content,
        ])->assertOk()->assertJsonPath('status', 'published');

        $this->get(route('services.index'))->assertOk()->assertSeeInOrder($changedOrder, false)
            ->assertSee('A listing summary under editorial review.')
            ->assertSee('An academic coaching photograph for review.');
        $this->get(route('home'))->assertOk()->assertSeeInOrder($changedOrder, false);
        $this->get(route('services.show', 'academic-coaching'))->assertOk()->assertDontSee('A listing summary under editorial review.');
        $this->get(route('admin.services.index'))->assertOk()
            ->assertViewHas('managementState', fn (array $state): bool => $state['cards']['academic-coaching']['actor'] === $editor->name);
        $this->assertDatabaseHas('admin_activities', ['action' => 'Published revision', 'subject' => 'Services Overview']);
    }

    public function test_owner_cannot_publish_invalid_order_or_incomplete_listing_metadata(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());

        $content = $this->content($initial);
        $content['listing']['order'][0] = $content['listing']['order'][1];
        $content['listing']['order'][2] = 'new-service';
        $content['listing']['metadata']['academic-coaching']['summary'] = '';
        $content['introduction']['position_x'] = -1;
        $this->postJson(route('admin.services.publish'), [
            'version' => $initial->version(), 'content' => $content,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'content.listing.order.0', 'content.listing.order.2', 'content.listing.metadata.academic-coaching.summary', 'content.introduction.position_x',
        ]);

        $content = $this->content($initial);
        unset($content['listing']['metadata']['adhd']);
        $this->putJson(route('admin.services.draft'), [
            'version' => $initial->version(), 'content' => $content,
        ])->assertUnprocessable()->assertJsonValidationErrors('content.listing.metadata');
        $this->assertDatabaseCount('cms_revisions', 1);
    }

    public function test_service_revisions_reject_stale_updates_and_restore_as_new_drafts(): void
    {
        $initial = $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        $content = $this->content($initial);
        $content['introduction']['heading'] = 'Updated Services heading';
        $published = $this->postJson(route('admin.services.publish'), [
            'version' => $initial->version(), 'content' => $content,
        ])->assertOk();

        $this->putJson(route('admin.services.draft'), [
            'version' => $initial->version(), 'content' => $this->content($initial),
        ])->assertConflict();
        $this->postJson(route('admin.services.restore', $initial), ['version' => $initial->version()])->assertConflict();

        $this->login(Administrator::factory()->create());
        $this->get(route('admin.services.history'))->assertOk()->assertSee('Revision 1')->assertSee('Revision 2');
        $this->post(route('admin.services.restore', $initial), ['version' => $published->json('version')])
            ->assertRedirectToRoute('admin.services.edit');
        $this->assertSame($initial->sections, $this->page()->currentDraft->sections);
        $this->assertSame(3, $this->page()->currentDraft->number);
        $this->get(route('services.index'))->assertOk()->assertSee('Updated Services heading');
        $this->get(route('admin.services.preview'))->assertOk()->assertDontSee('Updated Services heading');
    }

    public function test_unsaved_preview_is_session_scoped_and_leaves_public_content_and_other_pages_untouched(): void
    {
        $initial = $this->initialize();
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $homepage = CmsPage::query()->where('slug', 'home')->firstOrFail()->publishedRevision;
        $this->login(Administrator::factory()->create());
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());

        $content = $this->content($initial);
        $content['introduction']['heading'] = '<script>Unsaved service heading</script>';
        $url = $this->postJson(route('admin.services.preview.store'), ['content' => $content])->assertOk()->json('url');
        $this->get($url)->assertOk()->assertSee($content['introduction']['heading'])->assertDontSee('<script', false)
            ->assertHeaderContains('Cache-Control', 'no-store');
        $this->get(route('services.index'))->assertOk()->assertDontSee('Unsaved service heading');
        $this->get(route('admin.services.preview', ['revision' => $homepage->id]))->assertNotFound();
        $this->get(str_replace('/services/overview/preview', '/homepage/preview', $url))->assertNotFound();
        $this->assertDatabaseCount('cms_revisions', 2);

        $this->app['session']->driver()->migrate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($url)->assertNotFound();
    }

    public function test_services_overview_uses_the_shared_media_library_and_keeps_draft_images_private(): void
    {
        Storage::fake(config('cms.media_disk'));
        $initial = $this->initialize();
        $this->login(Administrator::factory()->create());
        $this->getJson(route('admin.services.media.index', ['search' => 'hero-consultation-room']))
            ->assertOk()->assertJsonPath('data.0.name', 'hero-consultation-room.webp');
        $id = $this->postJson(route('admin.services.media.store'), [
            'image' => UploadedFile::fake()->image('alternate-room.jpg', 640, 400),
            'alt' => 'A different consultation room.',
        ])->assertCreated()->json('image.id');

        $media = CmsMedia::query()->findOrFail($id);
        $content = $this->content($initial);
        $content['introduction']['image'] = ['media_id' => $media->id, 'alt' => 'A different consultation room.'];
        $draft = $this->putJson(route('admin.services.draft'), [
            'version' => $initial->version(), 'content' => $content,
        ])->assertOk();
        $this->get(route('admin.services.preview'))->assertOk()->assertSee('A different consultation room.');
        $this->get(route('admin.services.published-preview'))->assertOk()->assertDontSee('A different consultation room.');
        $this->get(route('cms-media.show', $media))->assertNotFound();

        $this->login(Administrator::factory()->owner()->create());
        $this->postJson(route('admin.services.publish'), [
            'version' => $draft->json('version'), 'content' => $content,
        ])->assertOk();
        $this->get(route('services.index'))->assertOk()->assertSee('A different consultation room.');
        $this->get(route('cms-media.show', $media))->assertOk();
    }

    private function initialize(): CmsRevision
    {
        $this->artisan('cms:initialize-services')->assertSuccessful();

        return $this->page()->publishedRevision;
    }

    private function page(): CmsPage
    {
        return CmsPage::query()->where('slug', 'services')->firstOrFail();
    }

    private function content(CmsRevision $revision): array
    {
        return app(ServicesContent::class)->unpack($revision);
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
