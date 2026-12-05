<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsInitializers;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_library_shows_the_existing_bundled_catalogue_and_real_usage(): void
    {
        $this->login();
        $this->get(route('admin.media.index'))->assertOk()->assertSee('View Usage Report');
        app(CmsInitializers::class)->initializeMissing();
        $office = CmsMedia::query()->where('path', 'images/home/appointment-office.webp')->firstOrFail();
        $thumbnail = CmsMedia::query()->where('path', 'images/home/service-adhd.jpg')->firstOrFail();

        $this->getJson(route('admin.media.catalog', ['category' => 'bundled', 'size' => 12]))
            ->assertOk()
            ->assertJsonPath('counts.bundled', 41)
            ->assertJsonPath('counts.uploaded', 0)
            ->assertJsonCount(12, 'results.data');
        $this->getJson(route('admin.media.catalog', ['category' => 'bundled', 'page' => 2]))
            ->assertOk()->assertJsonPath('results.current_page', 2);
        $this->getJson(route('admin.media.details', $office))
            ->assertOk()->assertJsonPath('status', 'published')->assertJsonPath('uploaded', null)
            ->assertJsonFragment(['page' => 'Homepage'])->assertJsonFragment(['page' => 'Telepsychiatry']);
        $this->getJson(route('admin.media.details', $thumbnail))
            ->assertOk()->assertJsonFragment(['section' => 'ADHD service card'])
            ->assertJsonFragment(['page' => 'Homepage'])->assertJsonFragment(['page' => 'Services Overview']);
        $this->get(route('admin.media.thumbnail', $thumbnail))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('admin.media.download', $thumbnail))->assertOk()->assertDownload('service-adhd.jpg');
    }

    public function test_metadata_backfill_preserves_asset_ids_default_text_and_uploaded_bytes(): void
    {
        $disk = Storage::fake('local');
        $this->login();
        $initializers = app(CmsInitializers::class);
        $initializers->initializeMissing();
        $bundled = CmsMedia::query()->where('path', 'images/home/hero-mountains.webp')->firstOrFail();
        $bundled->forceFill(['width' => null, 'original_name' => null, 'alt_text' => 'Edited asset default'])->save();
        $uploaded = $this->upload('existing-upload.png');
        $bytes = $disk->get($uploaded->path);

        $this->assertSame([], $initializers->initializeMissing());

        $this->assertModelExists($bundled);
        $this->assertSame('hero-mountains.webp', $bundled->fresh()->original_name);
        $this->assertGreaterThan(0, $bundled->fresh()->width);
        $this->assertSame('Edited asset default', $bundled->fresh()->alt_text);
        $this->assertSame($bytes, $disk->get($uploaded->path));
        $this->assertDatabaseCount('cms_media', 42);
    }

    public function test_a_batch_keeps_successful_images_and_each_upload_reuses_validation_and_the_picker(): void
    {
        Storage::fake('local');
        $editor = $this->login();
        $first = $this->upload('local-blue-image.png');
        $this->postJson(route('admin.media.store'), [
            'image' => UploadedFile::fake()->createWithContent('unreadable.png', 'invalid image bytes'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
        $second = $this->upload('local-green-image.jpg');

        $this->getJson(route('admin.media.catalog', ['query' => 'local-', 'source' => 'uploaded', 'type' => 'image/png', 'usage' => 'unused', 'uploaded_on' => now(config('admin.timezone'))->toDateString(), 'sort' => 'size']))
            ->assertOk()->assertJsonPath('results.total', 1)->assertJsonPath('results.data.0.id', $first->id);
        $this->getJson(route('admin.media.catalog', ['query' => 'Default fixture text', 'sort' => 'name']))
            ->assertOk()->assertJsonPath('results.data.1.id', $second->id);
        $this->getJson(route('admin.media.catalog', ['sort' => 'id desc']))->assertUnprocessable();
        $this->getJson(route('admin.homepage.media.index', ['search' => 'local-blue']))
            ->assertOk()->assertJsonPath('data.0.id', $first->id);
        $this->getJson(route('admin.media.details', $first))->assertOk()
            ->assertJsonPath('uploader', $editor->name)->assertJsonPath('width', 480)->assertJsonPath('height', 240);
        $this->assertDatabaseCount('cms_media', 2);
    }

    public function test_asset_alt_edits_apply_to_future_selections_and_keep_published_draft_and_historical_alt_values(): void
    {
        Storage::fake('local');
        $actor = $this->login(owner: true);
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $image = $this->upload('hero-alt-fixture.png');
        $home = app(HomepageContent::class);
        $page = $this->homepage();
        $content = $home->unpack($page->publishedRevision);
        $content['hero']['images'][0] = ['media_id' => $image->id, 'alt' => 'Published placement alt', 'position' => 'mountains'];
        $published = app(CmsRevisions::class)->publishChanges($page, $actor, $home->pack($content), $page->publishedRevision->version());
        $content['hero']['images'][0]['alt'] = 'Draft placement alt';
        $draft = app(CmsRevisions::class)->saveDraft($page, $actor, $home->pack($content), $published->version());

        $this->patchJson(route('admin.media.update', $image), ['alt' => 'New asset default'])->assertOk();

        $this->get('/')->assertOk()->assertSee('alt="Published placement alt"', false)->assertDontSee('New asset default');
        $this->get(route('admin.homepage.preview', ['revision' => $draft->id, 'history' => 1]))
            ->assertOk()->assertSee('alt="Draft placement alt"', false);
        $this->get(route('admin.homepage.preview', ['revision' => $published->id, 'history' => 1]))
            ->assertOk()->assertSee('alt="Published placement alt"', false);
        $this->getJson(route('admin.homepage.media.index', ['search' => 'hero-alt-fixture']))
            ->assertOk()->assertJsonPath('data.0.alt', 'New asset default');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Updated default image alt text', 'administrator_id' => $actor->id]);
    }

    public function test_a_replacement_keeps_original_bytes_and_every_existing_revision_reference(): void
    {
        $disk = Storage::fake('local');
        $owner = $this->login(owner: true);
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $original = $this->upload('original.png');
        $home = app(HomepageContent::class);
        $page = $this->homepage();
        $content = $home->unpack($page->publishedRevision);
        $content['hero']['images'][0]['media_id'] = $original->id;
        unset($content['hero']['images'][0]['bundled_path']);
        $published = app(CmsRevisions::class)->publishChanges($page, $owner, $home->pack($content), $page->publishedRevision->version());
        $originalBytes = $disk->get($original->path);
        $references = $published->media()->orderBy('cms_media.id')->pluck('cms_media.id')->all();

        $replacement = $this->upload('replacement.png', $original->id);

        $this->assertNotSame($original->path, $replacement->path);
        $this->assertSame($originalBytes, $disk->get($original->path));
        $this->assertModelExists($original);
        $this->assertSame($published->id, $page->fresh()->publishedRevision->id);
        $this->assertContains($original->id, $references);
        $this->assertSame($references, $published->media()->orderBy('cms_media.id')->pluck('cms_media.id')->all());
        $this->get(route('cms-media.show', $original))->assertOk();
        $this->get(route('cms-media.show', $replacement))->assertNotFound();
        $this->assertDatabaseHas('admin_activities', ['action' => 'Uploaded replacement as a new asset']);
    }

    public function test_bundled_current_draft_and_archived_assets_are_protected_from_deletion(): void
    {
        Storage::fake('local');
        $owner = $this->login(owner: true);
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $asset = $this->upload('private-draft.png');
        $page = $this->homepage();
        $live = $page->publishedRevision;
        $sections = [['key' => 'hero', 'fields' => ['image' => ['media_id' => $asset->id]], 'media_ids' => [$asset->id]]];
        $draft = app(CmsRevisions::class)->saveDraft($page, $owner, $sections, $live->version());

        $this->getJson(route('admin.media.details', $asset))->assertOk()->assertJsonPath('status', 'draft');
        $this->get(route('cms-media.show', $asset))->assertNotFound();
        $this->get(route('admin.media.download', $asset))->assertOk()->assertDownload('private-draft.png');
        $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertConflict();
        app(CmsRevisions::class)->saveDraft($page, $owner, $live->sections, $draft->version());
        $this->getJson(route('admin.media.details', $asset))->assertOk()->assertJsonPath('status', 'historical')
            ->assertJsonPath('locations.0.revision', $draft->number);
        $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertConflict();
        $bundled = CmsMedia::query()->where('path', 'images/home/logo-mark.png')->firstOrFail();
        $this->deleteJson(route('admin.media.destroy', $bundled), ['confirmed' => true])->assertConflict();
        $this->assertDatabaseEmpty('cms_media_deletions');
        Storage::disk('local')->assertExists($asset->path);
    }

    public function test_missing_assets_and_legacy_revision_references_remain_protected_and_are_reported(): void
    {
        $disk = Storage::fake('local');
        $this->login(owner: true);
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $missing = $this->upload('missing.png');
        $legacy = $this->upload('legacy.png');
        $disk->delete($missing->path);
        $revision = $this->homepage()->publishedRevision;
        $sections = $revision->sections;
        $sections[0]['fields']['images'][0]['media_id'] = $legacy->id;
        $revision->forceFill(['sections' => $sections])->save();

        $this->getJson(route('admin.media.report'))->assertOk()->assertJsonPath('missing.0.name', 'missing.png');
        $this->getJson(route('admin.media.catalog', ['query' => 'missing.png']))->assertOk()
            ->assertJsonPath('results.data.0.id', $missing->id)->assertJsonPath('results.data.0.thumbnail', null);
        $this->getJson(route('admin.homepage.media.index', ['search' => 'missing.png']))->assertOk()
            ->assertJsonPath('data.0.id', $missing->id)->assertJsonPath('data.0.url', null);
        $this->getJson(route('admin.media.details', $legacy))->assertOk()->assertJsonPath('status', 'published');
        $this->deleteJson(route('admin.media.destroy', $missing), ['confirmed' => true])->assertConflict();
        $this->deleteJson(route('admin.media.destroy', $legacy), ['confirmed' => true])->assertConflict();
        $this->assertModelExists($missing);
        $disk->assertExists($legacy->path);
    }

    public function test_only_an_owner_can_confirm_unused_upload_deletion_and_stale_selections_cannot_be_saved(): void
    {
        $disk = Storage::fake('local');
        $this->get(route('admin.media.index'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.media.download', 1))->assertRedirectToRoute('admin.login');
        $this->login();
        $asset = $this->upload('unused.png');
        $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertForbidden();
        $this->assertModelExists($asset);
        $owner = $this->login(owner: true);
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $page = $this->homepage();

        $this->deleteJson(route('admin.media.destroy', $asset))->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertOk()->assertExactJson(['pending' => false]);

        $this->assertModelMissing($asset);
        $this->assertDatabaseEmpty('cms_media_deletions');
        $disk->assertMissing($asset->path);
        $this->getJson(route('admin.homepage.media.index', ['search' => 'unused.png']))->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Deleted media file', 'administrator_id' => $owner->id]);
        $this->expectException(ValidationException::class);
        app(CmsRevisions::class)->saveDraft($page, $owner, [['key' => 'hero', 'fields' => ['image' => ['media_id' => $asset->id]]]], $page->publishedRevision->version());
    }

    public function test_failed_file_cleanup_is_retryable_after_the_database_commit(): void
    {
        $originalDisk = Storage::fake('local');
        $this->login(owner: true);
        $asset = $this->upload('recoverable.png');
        $manager = Storage::getFacadeRoot();
        $failingDisk = Mockery::mock(FilesystemAdapter::class);
        $failingDisk->shouldReceive('exists')->with($asset->path)->andReturn(true);
        $failingDisk->shouldReceive('delete')->with($asset->path)->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($failingDisk);

        try {
            $this->deleteJson(route('admin.media.destroy', $asset), ['confirmed' => true])->assertAccepted()->assertJsonPath('pending', true);
        } finally {
            Storage::swap($manager);
        }

        $this->assertModelMissing($asset);
        $originalDisk->assertExists($asset->path);
        $this->getJson(route('admin.media.report'))->assertOk()->assertJsonPath('pending.0.name', 'recoverable.png')
            ->assertDontSee($asset->path);
        $this->postJson(route('admin.media.retry', $asset->id))->assertOk()->assertExactJson(['pending' => false]);
        $originalDisk->assertMissing($asset->path);
        $this->assertDatabaseEmpty('cms_media_deletions');
    }

    public function test_the_library_returns_sanitized_unavailable_responses_when_the_database_is_down(): void
    {
        config(['app.debug' => false]);
        $this->login();
        $connection = DB::connection();
        $prefix = $connection->getTablePrefix();
        $connection->setTablePrefix('unavailable_');

        try {
            $this->getJson(route('admin.media.catalog'))->assertServiceUnavailable()
                ->assertExactJson(['message' => 'Media Library is temporarily unavailable. Try again shortly.']);
            $this->get(route('admin.media.report'))->assertServiceUnavailable()
                ->assertSee('Media Library is temporarily unavailable')->assertDontSee('SQLSTATE');
        } finally {
            $connection->setTablePrefix($prefix);
        }
    }

    private function upload(string $name, ?int $replacement = null): CmsMedia
    {
        $response = $this->postJson(route('admin.media.store'), [
            'image' => UploadedFile::fake()->image($name, 480, 240),
            'alt' => 'Default fixture text',
            'replacement_for' => $replacement,
        ])->assertCreated();

        return CmsMedia::query()->findOrFail($response->json('image.id'));
    }

    private function homepage(): CmsPage
    {
        return CmsPage::query()->where('slug', 'home')->firstOrFail();
    }

    private function login(bool $owner = false): Administrator
    {
        $admin = ($owner ? Administrator::factory()->owner() : Administrator::factory())->create();
        $this->actingAs($admin, 'admin')->withSession(['admin.session_version' => $admin->session_version]);

        return $admin;
    }
}
