<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Support\CmsInitializers;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\InsuranceCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InsuranceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_release_imports_the_eight_existing_providers_without_inventing_verification(): void
    {
        $initializers = app(CmsInitializers::class);
        $this->assertContains(InsuranceCollection::SLUG, $initializers->initializeMissing());
        $this->assertSame([], $initializers->initializeMissing());

        $collection = app(InsuranceCollection::class);
        $rows = $collection->rows($this->page()->publishedRevision);
        $this->assertSame(config('practice.insurance_providers'), array_column($rows, 'name'));
        $this->assertSame(InsuranceCollection::BADGES, array_column($rows, 'badge'));
        $this->assertSame(array_fill(0, 8, 'pending'), array_column($rows, 'verification_status'));
        $this->assertSame(array_fill(0, 8, null), array_column($rows, 'verification'));
        $this->get('/')->assertOk()->assertSeeInOrder(config('practice.insurance_providers'))->assertSee(HomepageContent::INSURANCE_NOTICE);
        $this->get('/patient-information')->assertOk()->assertSee('Confirm plan participation and benefits directly with both the practice and your insurer.');
        $this->get('/office-fees-policies')->assertOk()->assertSee('Appointment and payment details are available in the policies below.');
    }

    public function test_import_uses_published_homepage_entries_and_preserves_embedded_drafts_for_private_history(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $home = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $published = $home->publishedRevision;
        $sections = $published->sections;
        foreach ($sections as &$section) {
            if ($section['key'] === 'insurance') {
                $section['fields']['providers'] = [['name' => 'Published local provider fixture']];
            }
        }
        unset($section);
        $published->forceFill(['sections' => $sections])->save();
        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        foreach ($sections as &$section) {
            if ($section['key'] === 'insurance') {
                $section['fields']['providers'] = [['name' => 'Unpublished local provider fixture']];
            }
        }
        unset($section);
        $draft = app(CmsRevisions::class)->saveDraft($home, $owner, $sections, $published->version());

        $this->artisan('cms:initialize-insurance')->assertSuccessful();
        $this->artisan('cms:initialize-insurance')->assertSuccessful();
        $this->assertEquals($sections, $draft->fresh()->sections);
        $this->get('/')->assertSee('Published local provider fixture')->assertDontSee('Unpublished local provider fixture');
        $this->get(route('admin.homepage.edit'))->assertSee('Manage Insurance Providers')->assertSee('This draft contains provider entries');
        $this->get(route('admin.homepage.preview', ['revision' => $draft->id, 'history' => 1]))->assertSee('Unpublished local provider fixture');
        $this->assertDatabaseHas('administrators', ['id' => $owner->id]);
    }

    public function test_a_new_provider_needs_practice_confirmation_and_owner_publication(): void
    {
        $this->initialize();
        $this->get(route('admin.insurance.index'))->assertRedirectToRoute('admin.login');
        $editor = Administrator::factory()->create();
        $this->login($editor);
        $this->get(route('admin.insurance.index'))->assertOk()->assertSee('Accepted Insurance Management')->assertSee('Verification & Notes');
        [$items, $version] = $this->working();
        $items[] = $new = $this->entry();
        $saved = $this->putJson(route('admin.insurance.draft'), $this->payload($items, $version))->assertOk()->json('version');
        $this->putJson(route('admin.insurance.draft'), $this->payload($items, $version))->assertConflict();
        $this->postJson(route('admin.insurance.publish'), $this->payload($items, $saved))->assertForbidden();
        $this->get('/')->assertDontSee($new['name']);

        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        $this->postJson(route('admin.insurance.publish'), $this->payload($items, $saved))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.8.confirm');
        $items[8]['confirm'] = true;
        $items[8]['notes'] = 'Private participation note fixture';
        $items[8]['reference'] = 'Private supporting reference fixture';
        $published = $this->postJson(route('admin.insurance.publish'), $this->payload($items, $saved))->assertOk();
        $this->assertSame($owner->name, $published->json('metadata.'.$new['id'].'.recorded_by'));
        $this->get('/')->assertSee($new['name'])->assertDontSee('Private participation note fixture')->assertDontSee('Private supporting reference fixture')->assertSee(HomepageContent::INSURANCE_NOTICE);
        $this->get(route('admin.insurance.preview', ['published' => 1]))->assertSee($new['name'])->assertDontSee('Private participation note fixture');
        $items[8]['confirm'] = false;
        $items[8]['display_name'] = 'Changed display name fixture';
        $this->postJson(route('admin.insurance.publish'), $this->payload($items, $published->json('version')))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.8.confirm');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Recorded practice confirmation', 'administrator_id' => $owner->id]);
    }

    public function test_logo_uploads_use_the_existing_pipeline_and_withdrawn_logos_stay_private(): void
    {
        Storage::fake('local');
        $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        $upload = route('admin.insurance.media.store');
        $this->postJson($upload, [
            'image' => UploadedFile::fake()->createWithContent('unsafe.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
        $id = $this->postJson($upload, ['image' => UploadedFile::fake()->image('logo.png', 480, 240), 'alt' => 'Local logo fixture'])
            ->assertCreated()->json('image.id');
        [$items, $version] = $this->working();
        $initial = $this->page()->publishedRevision;
        $items[0]['media_id'] = $id;
        $items[0]['use_badge'] = false;
        $this->postJson(route('admin.insurance.publish'), $this->payload($items, $version))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.0.alt');
        $items[0]['alt'] = 'Local logo fixture';
        $draft = $this->putJson(route('admin.insurance.draft'), $this->payload($items, $version))->assertOk()->json('version');
        $this->get(route('cms-media.show', $id))->assertNotFound();
        $this->get(route('admin.insurance.preview'))->assertSee('Local logo fixture');
        $live = $this->postJson(route('admin.insurance.publish'), $this->payload($items, $draft))->assertOk()->json('version');
        $this->get(route('cms-media.show', $id))->assertOk();
        $file = $this->page()->publishedRevision->media()->findOrFail($id);
        $disk = Storage::disk($file->disk);
        $contents = $disk->get($file->path);
        $disk->delete($file->path);
        $this->get('/')->assertOk()->assertSee('Medicare')->assertDontSee(route('cms-media.show', $id));
        $disk->put($file->path, $contents);
        $items[0]['visible'] = false;
        $withdrawn = $this->postJson(route('admin.insurance.publish'), $this->payload($items, $live))->assertOk();
        $this->assertSame('withdrawn', $withdrawn->json('content.items.0.verification_status'));
        $ids = $this->page()->publishedRevision->media->modelKeys();
        $this->assertContains($id, $ids);
        $this->get(route('cms-media.show', $id))->assertNotFound();
        $this->get(route('admin.insurance.preview', ['revision' => $initial->id]))->assertSee('Medicare');
        $this->artisan('cms:initialize-insurance')->assertSuccessful();
        $this->get('/')->assertDontSee('Medicare');
    }

    public function test_order_restoration_and_empty_collections_do_not_reactivate_providers_or_restore_old_verification(): void
    {
        $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        [$items, $version] = $this->working();
        $initial = $this->page()->publishedRevision;
        $id = $items[0]['id'];
        $items[0]['display_name'] = 'Changed local display';
        $items[0]['confirm'] = true;
        $items = array_reverse($items);
        $published = $this->postJson(route('admin.insurance.publish'), $this->payload($items, $version))->assertOk();
        $this->get('/')->assertSeeInOrder([$items[0]['name'], 'Changed local display']);
        $restored = $this->postJson(route('admin.insurance.restore'), [
            'revision' => $initial->id, 'entry' => $id, 'version' => $published->json('version'),
        ])->assertOk();
        $working = $restored->json('content.items');
        $this->assertSame(array_column($items, 'id'), array_column($working, 'id'));
        $this->assertSame('review', $working[7]['verification_status']);
        $this->assertFalse($restored->json('metadata.'.$id.'.recorded'));
        $this->get('/')->assertSee('Changed local display');

        foreach ($working as &$item) {
            $item['visible'] = false;
        }
        unset($item);
        $empty = $this->postJson(route('admin.insurance.publish'), $this->payload($working, $restored->json('version')))->assertOk();
        $this->artisan('cms:initialize-insurance')->assertSuccessful();
        $this->get('/')->assertDontSee('homepage-insurance', false)->assertDontSee('Medicare');
        $this->get(route('admin.insurance.preview', ['published' => 1]))->assertSee('There are no insurance providers to preview');
        $working = $empty->json('content.items');
        $working[7]['visible'] = true;
        $this->postJson(route('admin.insurance.publish'), $this->payload($working, $empty->json('version')))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.7.confirm');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Withdrew insurance providers']);
    }

    public function test_working_previews_are_private_and_never_render_notes(): void
    {
        $this->initialize();
        $this->login(Administrator::factory()->create());
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        [$rows] = $this->working();
        $rows[0]['display_name'] = '<b>Local preview text</b>';
        $rows[0]['notes'] = 'Unpublished internal note fixture';
        $url = $this->postJson(route('admin.insurance.preview.store'), ['content' => ['items' => $rows]])->assertOk()->json('url');
        $this->get($url)->assertOk()->assertSee('<b>Local preview text</b>')->assertDontSee('<b>Local preview text</b>', false)
            ->assertDontSee('Unpublished internal note fixture')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/')->assertDontSee('Local preview text');
        session()->regenerate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($url)->assertNotFound();
    }

    private function initialize(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->artisan('cms:initialize-insurance')->assertSuccessful();
    }

    private function page(): CmsPage
    {
        return app(InsuranceCollection::class)->page();
    }

    private function working(): array
    {
        $collection = app(InsuranceCollection::class);
        $revision = $this->page()->currentDraft ?? $this->page()->publishedRevision;

        return [$collection->editable($collection->rows($revision)), $revision->version()];
    }

    private function entry(): array
    {
        return [
            'id' => (string) Str::uuid(), 'name' => 'Local insurance provider fixture', 'display_name' => null,
            'media_id' => null, 'alt' => null, 'use_badge' => false, 'visible' => true,
            'verification_status' => 'pending', 'notes' => null, 'reference' => null, 'review_on' => null, 'confirm' => false,
        ];
    }

    private function payload(array $rows, string $version): array
    {
        return ['content' => ['items' => $rows], 'version' => $version];
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
