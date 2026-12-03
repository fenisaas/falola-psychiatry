<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\HomepageContent;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_the_picker_returns_real_images_with_file_information(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->login(Administrator::factory()->create());

        $this->getJson(route('admin.homepage.media.index', ['search' => 'hero-mountains']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'hero-mountains.webp')
            ->assertJsonPath('data.0.source', 'Website image')
            ->assertJsonStructure(['data' => [['url', 'alt', 'width', 'height', 'bytes']]]);
    }

    public function test_uploads_reject_mismatched_extensions_svg_tiny_and_oversized_images(): void
    {
        $this->login(Administrator::factory()->create());
        $png = UploadedFile::fake()->image('original.png', 640, 360);

        foreach ([
            UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('dishonest.jpg', file_get_contents($png->getPathname())),
            UploadedFile::fake()->image('tiny.png', 30, 20),
            UploadedFile::fake()->image('large.png', 640, 360)->size(8193),
            UploadedFile::fake()->createWithContent('executable.png', '<?php echo "invalid image";'),
        ] as $file) {
            $this->postJson(route('admin.homepage.media.store'), ['image' => $file])->assertUnprocessable()
                ->assertJsonValidationErrors('image');
        }

        $this->assertDatabaseEmpty('cms_media');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_uploads_have_safe_private_filenames_and_become_public_when_a_visible_revision_is_published(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $editor = Administrator::factory()->create();
        $this->login($editor);

        $upload = $this->postJson(route('admin.homepage.media.store'), [
            'image' => UploadedFile::fake()->image('practice-photograph.png', 640, 360),
            'alt' => 'Office seating and a window.',
        ])->assertCreated()->assertJsonPath('image.width', 640)->assertJsonPath('image.alt', 'Office seating and a window.');
        $photo = CmsMedia::query()->findOrFail($upload->json('image.id'));

        $this->assertMatchesRegularExpression('~\Acms/images/[a-f0-9-]{36}\.png\z~', $photo->path);
        Storage::disk('local')->assertExists($photo->path);
        $this->get(route('cms-media.show', $photo))->assertNotFound();
        $this->get(route('admin.homepage.media.show', $photo))->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');

        $page = CmsPage::query()->sole();
        $initial = $page->publishedRevision()->firstOrFail();
        $content = app(HomepageContent::class)->unpack($initial);
        $content['hero']['images'][0] = ['media_id' => $photo->id, 'alt' => 'Edited alternative text', 'position' => 'top'];
        $draft = $this->putJson(route('admin.homepage.draft'), ['content' => $content, 'version' => $initial->version()])->assertOk();

        $this->get(route('cms-media.show', $photo))->assertNotFound();
        $this->login(Administrator::factory()->owner()->create());
        $this->postJson(route('admin.homepage.publish'), ['content' => $content, 'version' => $draft->json('version')])->assertOk();
        $this->get(route('cms-media.show', $photo))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('home'))->assertSee(route('cms-media.show', $photo), false)->assertSee('Edited alternative text');
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $editor->id, 'action' => 'Uploaded homepage image']);
        $this->assertFileExists(public_path('images/home/hero-mountains.webp'));

        $this->expectException(QueryException::class);
        $photo->delete();
    }

    public function test_missing_media_and_forged_paths_are_rejected_before_saving_a_revision(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->login(Administrator::factory()->owner()->create());
        $initial = CmsPage::query()->sole()->publishedRevision()->firstOrFail();
        $content = app(HomepageContent::class)->unpack($initial);
        $content['hero']['images'][0]['media_id'] = 999999;
        $this->putJson(route('admin.homepage.draft'), ['content' => $content, 'version' => $initial->version()])
            ->assertUnprocessable()->assertJsonValidationErrors('content.hero.images.0');

        $content['hero']['images'][0]['bundled_path'] = '../../storage/secret';
        $this->putJson(route('admin.homepage.draft'), ['content' => $content, 'version' => $initial->version()])
            ->assertUnprocessable()->assertJsonValidationErrors('content.hero.images.0');

        $this->assertDatabaseCount('cms_revisions', 1);
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
