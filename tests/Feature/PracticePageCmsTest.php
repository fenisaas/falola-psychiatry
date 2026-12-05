<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Support\CmsInitializers;
use App\Support\PracticePageContent;
use App\Support\PracticePolicyCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PracticePageCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_imports_each_page_once_with_the_approved_content_and_photographs(): void
    {
        $registry = app(CmsInitializers::class);
        $this->assertSame(PracticePageContent::slugs(), array_values(array_intersect($registry->initializeMissing(), PracticePageContent::slugs())));
        $this->assertSame([], $registry->initializeMissing());

        foreach (PracticePageContent::slugs() as $slug) {
            $content = new PracticePageContent($slug);
            $revision = $this->page($slug)->publishedRevision;
            $this->assertSame(1, $revision->number);
            $this->assertSame($content->approved()['hero']['heading'], $content->unpack($revision)['hero']['heading']);
            $this->assertTrue($revision->media()->where('path', $content->approved()['hero']['image']['bundled_path'])->exists());
            $this->get(route($slug))->assertOk()->assertSee($content->approved()['hero']['heading']);
        }

        $this->assertSame(PracticePolicyCatalog::officeFees(), $this->content('office-fees-policies')['fees']['paragraphs']);
        $this->assertCount(9, $this->content('office-fees-policies')['policies']['order']);
    }

    public function test_drafts_previews_attribution_and_publication_stay_with_the_selected_page(): void
    {
        $this->initializePages();
        $this->get(route('admin.telepsychiatry.edit'))->assertRedirectToRoute('admin.login');

        $editor = Administrator::factory()->create();
        $this->login($editor);
        foreach (PracticePageContent::slugs() as $slug) {
            $this->get(route('admin.'.$slug.'.edit'))->assertOk()->assertSee('Live Preview');
            $this->get(route('admin.'.$slug.'.history'))->assertOk()->assertSee('Revision History');
        }

        $tele = $this->content('telepsychiatry');
        $tele['hero']['heading'] = 'Telepsychiatry draft fixture';
        $teleVersion = $this->page('telepsychiatry')->publishedRevision->version();

        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $url = $this->postJson(route('admin.telepsychiatry.preview.store'), ['content' => $tele])->assertOk()->json('url');
        $this->get($url)->assertOk()->assertSee('Telepsychiatry draft fixture')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get(str_replace('/telepsychiatry/', '/patient-information/', $url))->assertNotFound();
        $this->get('/telepsychiatry')->assertDontSee('Telepsychiatry draft fixture');

        $patient = $this->content('patient-information');
        $patient['hero']['heading'] = 'Patient Information draft fixture';
        $patientVersion = $this->page('patient-information')->publishedRevision->version();
        $this->putJson(route('admin.patient-information.draft'), ['content' => $patient, 'version' => $patientVersion])->assertOk();
        $this->postJson(route('admin.telepsychiatry.publish'), ['content' => $tele, 'version' => $teleVersion])->assertForbidden();
        $saved = $this->putJson(route('admin.telepsychiatry.draft'), ['content' => $tele, 'version' => $teleVersion])->assertOk();
        $this->putJson(route('admin.telepsychiatry.draft'), ['content' => $tele, 'version' => $teleVersion])->assertConflict();
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $editor->id, 'subject' => 'Telepsychiatry', 'action' => 'Saved draft']);

        $this->login(Administrator::factory()->owner()->create());
        $this->postJson(route('admin.telepsychiatry.publish'), ['content' => $tele, 'version' => $saved->json('version')])->assertOk();
        $this->get('/telepsychiatry')->assertSee('Telepsychiatry draft fixture');
        $this->get('/patient-information')->assertDontSee('Patient Information draft fixture');
        $this->assertNotNull($this->page('patient-information')->currentDraft);
        $this->assertNull($this->page('office-fees-policies')->currentDraft);
    }

    public function test_the_fee_editor_validates_policy_order_and_retains_the_alabama_requirement_and_review_notes(): void
    {
        $this->initializePages();
        $this->login(Administrator::factory()->owner()->create());
        $content = $this->content('office-fees-policies');
        $version = $this->page('office-fees-policies')->publishedRevision->version();
        $bad = $content;
        $bad['policies']['order'][1] = 'check-in';
        $bad['policies']['entries']['telehealth']['visible'] = false;
        $bad['fees']['paragraphs'][1] = '';
        $this->postJson(route('admin.office-fees-policies.publish'), ['content' => $bad, 'version' => $version])
            ->assertUnprocessable()->assertJsonValidationErrors(['content.policies.order.1', 'content.fees.paragraphs.1']);

        $bad = $content;
        $bad['policies']['entries']['telehealth']['sections'][0]['paragraphs'][2] = 'Changed location fixture';
        $this->postJson(route('admin.office-fees-policies.publish'), ['content' => $bad, 'version' => $version])
            ->assertUnprocessable()->assertJsonValidationErrors(['content.policies.entries.telehealth.sections.0.paragraphs.2']);

        $content['policies']['entries']['laboratory']['visible'] = false;
        $content['policies']['entries']['privacy']['title'] = 'Privacy fixture heading';
        $content['policies']['order'] = array_reverse($content['policies']['order']);
        $content['fees']['paragraphs'][0] = 'Contact the practice for a fee verification fixture.';
        $this->postJson(route('admin.office-fees-policies.publish'), ['content' => $content, 'version' => $version])->assertOk();

        $live = $this->get('/office-fees-policies')->assertOk()->assertSeeInOrder(['Privacy fixture heading', 'Check-In & Appointments'])
            ->assertSee('Contact the practice for a fee verification fixture.')
            ->assertDontSee('Laboratory Testing')->assertDontSee('The cancellation timeline and fee should be confirmed');
        $this->assertSame(8, substr_count($live->getContent(), 'aria-controls="policy-panel-'));
        $this->get(route('admin.office-fees-policies.edit'))->assertSee('The cancellation timeline and fee should be confirmed');
        $this->get(route('admin.office-fees-policies.preview'))->assertSee('<details', false);
    }

    public function test_media_and_seo_publication_and_restoration_preserve_the_shared_integrations(): void
    {
        Storage::fake('local');
        $this->initializePages();
        $this->login(Administrator::factory()->owner()->create());
        $revision = $this->page('patient-information')->publishedRevision;
        $fields = $this->content('patient-information');

        $media = $this->postJson(route('admin.patient-information.media.store'), [
            'image' => UploadedFile::fake()->image('patient-information-test.jpg', 600, 400),
            'alt' => 'Local photograph fixture',
        ])->assertCreated()->json('image.id');
        $fields['hero']['image'] = ['media_id' => $media, 'alt' => 'Local photograph fixture'];
        $fields['seo']['title'] = 'Patient information SEO fixture';
        $fields['hero']['text'] = '<b>Escaped local fixture</b>';
        $fields['hero']['portal_url'] = 'https://example.test/separate-portal';
        $this->postJson(route('admin.patient-information.publish'), ['content' => $fields, 'version' => $revision->version()])
            ->assertUnprocessable()->assertJsonValidationErrors(['content.hero']);
        unset($fields['hero']['portal_url']);

        $saved = $this->putJson(route('admin.patient-information.draft'), ['content' => $fields, 'version' => $revision->version()])->assertOk();
        $this->get(route('cms-media.show', $media))->assertNotFound();

        $public = $this->postJson(route('admin.patient-information.publish'), ['content' => $fields, 'version' => $saved->json('version')])->assertOk();
        $this->get('/patient-information')->assertSee('Patient information SEO fixture')
            ->assertSee('<b>Escaped local fixture</b>')->assertDontSee('<b>Escaped local fixture</b>', false)
            ->assertSee(route('appointments'))->assertSee('rel="canonical" href="'.route('patient-information').'"', false);
        $this->get(route('cms-media.show', $media))->assertOk();

        $this->post(route('admin.patient-information.restore', $revision), ['version' => $public->json('version')])
            ->assertRedirectToRoute('admin.patient-information.edit');
        $this->assertEquals($revision->sections, $this->page('patient-information')->currentDraft->sections);
        $this->get('/patient-information')->assertSee('Patient information SEO fixture');

        $image = CmsMedia::query()->findOrFail($media);
        Storage::disk('local')->delete($image->path);
        $this->get(route('cms-media.show', $media))->assertNotFound();
    }

    private function initializePages(): void
    {
        foreach (PracticePageContent::slugs() as $slug) {
            $this->artisan('cms:initialize-practice-page', ['page' => $slug])->assertSuccessful();
        }
    }

    private function page(string $slug): CmsPage
    {
        return CmsPage::query()->where('slug', $slug)->firstOrFail();
    }

    private function content(string $slug): array
    {
        return new PracticePageContent($slug)->unpack($this->page($slug)->publishedRevision);
    }

    private function login(Administrator $administrator): void
    {
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => $administrator->session_version]);
    }
}
