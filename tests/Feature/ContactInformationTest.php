<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Support\ContactInformationConfiguration;
use App\Support\ContactInformationContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContactInformationTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_imports_the_existing_practice_details_once(): void
    {
        $this->initialize();
        $revision = $this->page()->publishedRevision;

        $this->artisan('cms:initialize-contact-information')->assertSuccessful();

        $this->assertSame($revision->id, $this->page()->publishedRevision->id);
        $this->assertDatabaseCount('cms_revisions', 1);
        $content = $this->content();
        $this->assertSame('+16593466314', $content['contact']['phone']);
        $this->assertSame('contact@falolapsychiatry.com', $content['contact']['email']);
        $this->assertSame('(949) 703-8754', $content['contact']['fax']);
        $this->assertSame('3516 Vann Road Suite 114-A, Trussville, AL 35235', $content['map']['confirmed_address']);
        $this->assertSame(array_fill(0, 7, 'unconfigured'), array_column($content['hours']['days'], 'status'));
        $this->assertNull($content['hours']['timezone']);
        $this->get('/contact')->assertOk()->assertSee('href="tel:+16593466314"', false)
            ->assertSee('mailto:contact@falolapsychiatry.com')->assertSee(config('practice.address.directions_url'))
            ->assertSee(config('practice.address.map_embed_url'))->assertSee('Please contact our office to confirm current office hours');
    }

    public function test_guests_cannot_preview_and_editors_can_save_but_cannot_publish(): void
    {
        $this->initialize();
        $preview = route('admin.contact-information.preview');

        $this->get($preview)->assertRedirectToRoute('admin.login');
        $this->login();
        $content = $this->changedContent();
        $version = $this->page()->publishedRevision->version();

        $this->get(route('admin.contact-information.edit'))->assertOk()->assertSee('Contact &amp; Office Information', false);
        $draft = $this->putJson(route('admin.contact-information.draft'), compact('content', 'version'))->assertOk();
        $this->postJson(route('admin.contact-information.publish'), ['version' => $draft->json('version'), 'confirmed' => true, 'content' => $content])->assertForbidden();
        $this->get($preview)->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('href="tel:+12025550121"', false)
            ->assertSee('mailto:contact@example.test')->assertDontSee('<iframe', false);
        $this->get('/contact')->assertOk()->assertDontSee('202) 555-0121')->assertDontSee('contact@example.test');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Saved draft', 'subject' => ContactInformationContent::TITLE]);
    }

    public function test_publication_requires_confirmation_and_stale_drafts_cannot_replace_newer_edits(): void
    {
        $this->initialize();
        $this->login(owner: true);
        $revision = $this->page()->publishedRevision;
        $originalVersion = $revision->version();
        $content = $this->changedContent();
        $draft = $this->putJson(route('admin.contact-information.draft'), ['content' => $content, 'version' => $originalVersion])->assertOk();
        $this->putJson(route('admin.contact-information.draft'), ['content' => $this->content(), 'version' => $originalVersion])->assertConflict();
        $this->postJson(route('admin.contact-information.publish'), ['content' => $content, 'version' => $draft->json('version')])->assertUnprocessable()->assertJsonValidationErrors('confirmed');

        $this->assertSame($revision->id, $this->page()->publishedRevision->id);
        $this->assertDatabaseCount('cms_revisions', 2);
        $this->get('/appointments')->assertOk()->assertSee('tel:+16593466314')->assertDontSee('tel:+12025550121');
        $this->get('/patient-portal')->assertOk()->assertSee('tel:+16593466314')->assertDontSee('tel:+12025550121');
    }

    public function test_telephone_email_hours_and_unapproved_map_fields_are_validated(): void
    {
        $this->initialize();
        $this->login();
        $version = $this->page()->publishedRevision->version();
        $content = $this->content();
        $content['contact']['phone'] = 'javascript:alert(1)';
        $content['contact']['email'] = 'hello@example.test?bcc=other@example.test';
        $content['map']['embed_url'] = 'https://www.google.com.evil.test/';
        $content['location']['street'] = '';
        $this->putJson(route('admin.contact-information.draft'), compact('content', 'version'))
            ->assertUnprocessable()->assertJsonValidationErrors(['content.contact.phone', 'content.contact.email', 'content.map', 'content.location.street']);

        $content = $this->content();
        $content['contact']['phone_label'] = '(202) 555-0121';
        $content['contact']['fax'] = '12';
        $content['hours']['days'][0] = ['status' => 'open', 'opens' => '17:00', 'closes' => '09:00'];
        $this->putJson(route('admin.contact-information.draft'), compact('content', 'version'))
            ->assertUnprocessable()->assertJsonValidationErrors(['content.contact.phone_label', 'content.contact.fax', 'content.hours.timezone', 'content.hours.days.0.closes']);
    }

    public function test_map_confirmation_is_bound_to_the_address_and_maps_use_a_fixed_provider_route(): void
    {
        $configuration = app(ContactInformationConfiguration::class);
        $module = app(ContactInformationContent::class);
        $content = $module->approved();
        $content['location']['street'] = '100 Example Road & Court';
        $draft = $configuration->validate($content);
        $this->assertNull($draft['map']['confirmed_address']);

        try {
            $configuration->validate($content, publishing: true);
            $this->fail('An obsolete address confirmation was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('content.map.confirmed_address', $exception->errors());
        }

        $content['map']['confirmed_address'] = '100 Example Road & Court Suite 114-A, Trussville, AL 35235';
        $display = $module->presentation($configuration->validate($content, publishing: true));

        $this->assertSame('https://www.google.com/maps?q=100+Example+Road+%26+Court+Suite+114-A%2C+Trussville%2C+AL+35235&output=embed', $display['map_url']);
        $this->assertSame('https://www.google.com/maps/dir/?api=1&destination=100+Example+Road+%26+Court+Suite+114-A%2C+Trussville%2C+AL+35235', $display['directions_url']);
    }

    public function test_preview_uses_real_public_templates_and_restoring_history_stays_private(): void
    {
        $this->initialize();
        $this->login(owner: true);

        $baseline = $this->page()->publishedRevision;
        $content = $this->changedContent();
        $content['location']['street'] = '100 Example Road';
        $content['hours']['timezone'] = 'America/Chicago';
        $content['hours']['days'][0] = ['status' => 'open', 'opens' => '09:00', 'closes' => '12:00'];
        $content['display']['show_email'] = false;
        $content['display']['show_fax'] = false;
        $content['display']['directions_label'] = 'Find the Office';

        $version = $baseline->version();
        $draft = $this->putJson(route('admin.contact-information.draft'), compact('content', 'version'))->assertOk();
        $this->get(route('admin.contact-information.preview', ['target' => 'map']))->assertOk()
            ->assertSee('100 Example Road')->assertSee('Find the Office')->assertSee('09:00 – 12:00')->assertDontSee('mailto:contact@example.test');
        $this->get(route('admin.contact-information.preview', ['target' => 'office']))->assertOk()
            ->assertSee('100 Example Road')->assertSee('data-office-building-photo', false);
        $this->get(route('admin.contact-information.preview', ['target' => 'footer']))->assertOk()
            ->assertSee('data-site-footer', false)->assertDontSee('Fax: (949) 703-8754');
        $this->get(route('admin.contact-information.preview', ['target' => 'appointments']))->assertOk()
            ->assertSee('Online Scheduling Is Temporarily Unavailable')->assertSee('tel:+12025550121');
        $this->get(route('admin.contact-information.preview', ['target' => 'patient-portal']))->assertOk()
            ->assertSee('Portal Link Temporarily Unavailable')->assertSee('tel:+12025550121');
        $this->get(route('admin.contact-information.preview', ['revision' => $baseline->id]))->assertOk()->assertDontSee('100 Example Road');
        $this->get(route('admin.contact-information.history'))->assertOk()->assertSee('Office Hours');
        $this->post(route('admin.contact-information.restore', $baseline), ['version' => $draft->json('version')])->assertRedirectToRoute('admin.contact-information.edit');
        $this->assertSame($baseline->id, $this->page()->publishedRevision->id);
        $this->get(route('admin.contact-information.preview'))->assertOk()->assertDontSee('100 Example Road');
    }

    private function login(bool $owner = false): void
    {
        $actor = ($owner ? Administrator::factory()->owner() : Administrator::factory())->create();
        $this->actingAs($actor, 'admin')->withSession(['admin.session_version' => $actor->session_version]);
    }

    private function initialize(): void
    {
        $this->artisan('cms:initialize-contact-information')->assertSuccessful();
    }

    private function page(): CmsPage
    {
        return CmsPage::query()->where('slug', ContactInformationContent::SLUG)->firstOrFail();
    }

    private function content(): array
    {
        return app(ContactInformationContent::class)->unpack($this->page()->publishedRevision);
    }

    private function changedContent(): array
    {
        $content = $this->content();
        $content['contact']['phone'] = '+12025550121';
        $content['contact']['phone_label'] = '(202) 555-0121';
        $content['contact']['email'] = 'contact@example.test';

        return $content;
    }
}
