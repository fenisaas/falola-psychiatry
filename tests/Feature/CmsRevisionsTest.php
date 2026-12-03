<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsRevisions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CmsRevisionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_editors_can_draft_publish_and_restore_structured_revisions_without_overwriting_history(): void
    {
        $page = CmsPage::query()->create(['slug' => 'home', 'title' => 'Homepage', 'layout' => 'home']);
        $media = CmsMedia::query()->create([
            'disk' => 'public', 'path' => 'home/hero.webp', 'mime_type' => 'image/webp',
        ]);
        $editor = Administrator::factory()->create();
        $revisions = app(CmsRevisions::class);
        $sections = [['key' => 'hero', 'fields' => ['heading' => 'First version'], 'media_ids' => [$media->id]]];

        $first = $revisions->saveDraft($page, $editor, $sections);
        $this->assertTrue($page->currentDraft()->first()->is($first));
        $this->assertNull($page->publishedRevision()->first());

        $firstPublished = $revisions->publish($page, $first, $editor);
        $this->assertNotNull($firstPublished->published_at);
        $this->assertSame($editor->id, $firstPublished->published_by);
        $this->assertNull($page->currentDraft()->first());

        $second = $revisions->saveDraft($page, $editor, [['key' => 'hero', 'fields' => ['heading' => 'Second version']]]);
        $secondPublished = $revisions->publish($page, $second, $editor);
        $this->assertSame('archived', $first->refresh()->status);

        $restored = $revisions->restoreAsDraft($page, $first, $editor);
        $this->assertTrue($page->publishedRevision()->first()->is($secondPublished));
        $this->assertSame($first->id, $restored->restored_from_id);
        $this->assertSame($sections, $restored->sections);
        $this->assertTrue($restored->media()->first()->is($media));
        $this->assertSame(3, $restored->number);

        $revisions->publish($page, $restored, $editor);
        $this->assertSame($sections, $page->publishedRevision()->first()->sections);
        $this->assertSame('First version', $first->refresh()->sections[0]['fields']['heading']);
        $this->assertDatabaseHas('admin_activities', [
            'administrator_id' => $editor->id,
            'subject' => 'Homepage',
            'action' => 'Restored revision 1 as a draft',
            'publication_status' => 'draft',
            'is_content' => true,
        ]);
    }

    public function test_a_superseded_draft_cannot_be_published(): void
    {
        $editor = Administrator::factory()->create();
        $page = CmsPage::query()->create(['slug' => 'home', 'title' => 'Homepage', 'layout' => 'home']);
        $revisions = app(CmsRevisions::class);
        $draft = $revisions->saveDraft($page, $editor, [['key' => 'hero', 'fields' => []]]);
        $revisions->saveDraft($page, $editor, [['key' => 'hero', 'fields' => ['title' => 'Updated heading']]]);

        $this->expectException(ValidationException::class);
        $revisions->publish($page, $draft, $editor);
    }

    public function test_inactive_accounts_cannot_create_drafts(): void
    {
        $editor = Administrator::factory()->create(['active' => false]);
        $page = CmsPage::query()->create(['slug' => 'home', 'title' => 'Homepage', 'layout' => 'home']);

        $this->expectException(AuthorizationException::class);
        app(CmsRevisions::class)->saveDraft($page, $editor, [['key' => 'hero', 'fields' => []]]);
    }
}
