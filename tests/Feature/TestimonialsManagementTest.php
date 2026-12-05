<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsInitializers;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\TestimonialCatalog;
use App\Support\TestimonialCollection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PDOException;
use Tests\TestCase;

class TestimonialsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_initialization_imports_each_existing_quote_without_inventing_ratings_or_consent(): void
    {
        $this->assertContains('testimonials', app(CmsInitializers::class)->initializeMissing());
        $this->assertSame([], app(CmsInitializers::class)->initializeMissing());
        $collection = app(TestimonialCollection::class);
        $rows = $collection->rows($this->page()->publishedRevision);
        $this->assertSame(TestimonialCatalog::all(), $collection->publicEntries($rows));
        $this->assertSame(array_fill(0, 11, null), array_column($rows, 'authorization'));
        $this->assertSame(array_fill(0, 11, null), array_column($rows, 'rating'));
        $this->get('/')->assertOk()->assertViewHas('testimonials', TestimonialCatalog::all());
    }

    public function test_import_prefers_a_published_homepage_collection_and_keeps_legacy_drafts_and_history_intact(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $home = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $published = $home->publishedRevision;
        $rows = [['name' => null, 'date' => null, 'quote' => 'Published homepage test fixture']];
        $this->appendEmbedded($published, $rows);
        $editor = Administrator::factory()->create();
        $this->login($editor);
        $content = app(HomepageContent::class)->unpack($published);
        $content['testimonials']['heading'] = 'Draft carousel heading';
        $draft = app(CmsRevisions::class)->saveDraft($home, $editor, app(HomepageContent::class)->pack($content), $published->version());
        $this->appendEmbedded($draft, [['quote' => 'Unpublished homepage test fixture']]);
        $before = $draft->fresh()->sections;

        $this->artisan('cms:initialize-testimonials')->assertSuccessful();
        $this->artisan('cms:initialize-testimonials')->assertSuccessful();
        $this->assertSame($before, $draft->fresh()->sections);
        $this->get('/')->assertViewHas('testimonials', $rows)->assertDontSee('Unpublished homepage test fixture');
        $this->get(route('admin.homepage.edit'))->assertSee('Manage Testimonials')->assertSee('This Homepage draft contains testimonial entries');
        $this->get(route('admin.homepage.preview', ['revision' => $draft->id, 'history' => 1]))->assertSee('Unpublished homepage test fixture');
        $this->assertDatabaseHas('administrators', ['id' => $editor->id]);
    }

    public function test_anonymous_entries_require_authorization_and_owner_publication(): void
    {
        $this->initialize();
        $this->get(route('admin.testimonials.index'))->assertRedirectToRoute('admin.login');
        $editor = Administrator::factory()->create();
        $this->login($editor);
        $this->get(route('admin.testimonials.index'))->assertOk()->assertSee('Testimonials Management')->assertDontSee('Google Reviews');
        [$items, $version] = $this->working();
        $new = $this->entry();
        $items[] = $new;
        $saved = $this->putJson(route('admin.testimonials.draft'), $this->payload($items, $version))->assertOk()->json('version');

        $this->putJson(route('admin.testimonials.draft'), $this->payload($items, $version))->assertConflict();
        $this->postJson(route('admin.testimonials.publish'), $this->payload($items, $saved))->assertForbidden();
        $this->get('/')->assertDontSee($new['quote']);

        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        $this->postJson(route('admin.testimonials.publish'), $this->payload($items, $saved))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.11.confirm');
        $items[11]['confirm'] = true;
        $published = $this->postJson(route('admin.testimonials.publish'), $this->payload($items, $saved))->assertOk();
        $this->assertTrue($published->json('metadata.'.$new['id'].'.recorded'));
        $this->get('/')->assertSee($new['quote'])->assertSee('Anonymous')->assertDontSee('administrator_id')->assertDontSee('out of 5 stars');
        $this->get(route('admin.testimonials.preview', ['published' => 1]))->assertSee($new['quote'])->assertDontSee('recorded_at');

        $items[11]['confirm'] = false;
        $items[11]['quote'] = 'Materially edited testimonial fixture';
        $this->postJson(route('admin.testimonials.publish'), $this->payload($items, $published->json('version')))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.11.confirm');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Published new testimonial entries', 'administrator_id' => $owner->id]);
    }

    public function test_draft_and_historical_preview_are_private_and_restoring_one_entry_preserves_newer_order(): void
    {
        $this->initialize();
        $owner = Administrator::factory()->owner()->create();
        $this->login($owner);
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        [$items, $version] = $this->working();
        $initial = $this->page()->publishedRevision;
        $initialId = $items[0]['id'];
        $initialQuote = $items[0]['quote'];
        $items[0]['quote'] = 'Edited testimonial fixture';
        $items[0]['confirm'] = true;
        $items = array_reverse($items);
        $preview = $this->postJson(route('admin.testimonials.preview.store'), ['content' => ['items' => $items]])->assertOk()->json('url');
        $this->get($preview)->assertOk()->assertSee('Edited testimonial fixture')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/')->assertDontSee('Edited testimonial fixture');
        session()->regenerate();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($preview)->assertNotFound();

        $published = $this->postJson(route('admin.testimonials.publish'), $this->payload($items, $version))->assertOk();
        $this->get('/')->assertSeeInOrder([$items[0]['quote'], 'Edited testimonial fixture']);
        $this->get(route('admin.testimonials.preview', ['revision' => $initial->id]))->assertSee($initialQuote);
        $this->getJson(route('admin.testimonials.history'))->assertOk()->assertJsonPath('data.0.number', 2);

        $restored = $this->postJson(route('admin.testimonials.restore'), [
            'revision' => $initial->id,
            'entry' => $initialId,
            'version' => $published->json('version'),
        ])->assertOk()->json('content.items');
        $this->assertSame(array_column($items, 'id'), array_column($restored, 'id'));
        $this->assertSame($initialQuote, $restored[10]['quote']);
        $this->get('/')->assertSee('Edited testimonial fixture')->assertDontSee($initialQuote);
        $this->assertDatabaseHas('cms_revisions', ['id' => $this->page()->currentDraft->id, 'restored_from_id' => $initial->id]);
    }

    public function test_withdrawing_every_entry_keeps_public_output_empty_and_homepage_edits_cannot_reactivate_entries(): void
    {
        $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        [$rows, $version] = $this->working();
        $initial = $this->page()->publishedRevision;
        $home = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $homeInitial = $home->publishedRevision;
        foreach ($rows as &$row) {
            $row['visible'] = false;
        }
        unset($row);

        $published = $this->postJson(route('admin.testimonials.publish'), $this->payload($rows, $version))->assertOk();
        $this->artisan('cms:initialize-testimonials')->assertSuccessful();
        $this->get('/')->assertOk()->assertViewHas('testimonials', [])->assertDontSee('data-testimonial-slide', false);
        $this->get(route('admin.testimonials.preview', ['published' => 1]))->assertSee('There are no testimonials to preview');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Withdrew testimonials']);

        $restored = $this->postJson(route('admin.testimonials.restore'), ['entry' => $rows[0]['id'], 'revision' => $initial->id, 'version' => $published->json('version')])->assertOk();
        $this->assertFalse($restored->json('content.items.0.visible'));
        $rows[0]['visible'] = true;
        $this->postJson(route('admin.testimonials.publish'), $this->payload($rows, $restored->json('version')))
            ->assertUnprocessable()->assertJsonValidationErrors('content.items.0.confirm');

        $this->post(route('admin.homepage.restore', $homeInitial), ['version' => $homeInitial->version()])->assertRedirectToRoute('admin.homepage.edit');
        $fields = app(HomepageContent::class)->unpack($home->fresh()->currentDraft);
        $this->postJson(route('admin.homepage.publish'), ['content' => $fields, 'version' => $home->fresh()->currentDraft->version()])->assertOk();
        $this->get('/')->assertViewHas('testimonials', []);
        $this->get(route('admin.homepage.preview', ['revision' => $homeInitial->id, 'history' => 1]))->assertSee($rows[0]['quote']);
        $this->get(route('admin.homepage.preview', ['revision' => $home->fresh()->publishedRevision->id, 'history' => 1]))->assertViewHas('testimonials', []);
    }

    public function test_single_entry_preserves_a_supplied_rating_and_has_no_autoplay(): void
    {
        $this->initialize();
        $this->login(Administrator::factory()->owner()->create());
        [$items, $version] = $this->working();
        foreach ($items as &$item) {
            $item['visible'] = false;
        }
        unset($item);
        $new = $this->entry();
        $new['rating'] = 4;
        $new['confirm'] = true;
        $items[] = $new;

        $this->postJson(route('admin.testimonials.publish'), $this->payload($items, $version))->assertOk();
        $response = $this->get('/')->assertOk()->assertSee('4 out of 5 stars')->assertDontSee('data-testimonial-autoplay', false);
        $this->assertSame(1, substr_count($response->getContent(), 'data-testimonial-slide'));
    }

    public function test_database_errors_do_not_log_testimonial_bindings(): void
    {
        Log::spy();
        Route::get('/test-testimonial-database-error', function (): never {
            throw new QueryException('test', 'insert into cms_revisions values (?)', ['Private local authorization fixture'], new PDOException('Fixture failure'));
        })->name('admin.testimonials.test-error');

        $this->get('/test-testimonial-database-error')->assertInternalServerError();

        Log::shouldHaveReceived('error', ['Testimonials database operation failed.', ['route' => 'admin.testimonials.test-error']])->once();
        Log::shouldHaveReceived('error')->once();
    }

    private function appendEmbedded(CmsRevision $revision, array $rows): void
    {
        $sections = $revision->sections;
        foreach ($sections as &$section) {
            if ($section['key'] === 'testimonials') {
                $section['fields']['entries'] = $rows;
            }
        }
        $revision->forceFill(['sections' => $sections])->save();
    }

    private function initialize(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->artisan('cms:initialize-testimonials')->assertSuccessful();
    }

    private function page(): CmsPage
    {
        return app(TestimonialCollection::class)->page();
    }

    private function working(): array
    {
        $collection = app(TestimonialCollection::class);
        $revision = $this->page()->currentDraft ?? $this->page()->publishedRevision;

        return [$collection->editable($collection->rows($revision)), $revision->version()];
    }

    private function payload(array $items, string $version): array
    {
        return ['content' => ['items' => $items], 'version' => $version];
    }

    private function entry(): array
    {
        return ['id' => (string) Str::uuid(), 'quote' => 'Local anonymous testimonial fixture', 'name' => null, 'rating' => null, 'source' => null, 'visible' => true, 'confirm' => false];
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
