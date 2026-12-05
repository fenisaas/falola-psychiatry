<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Administrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_dashboard_reports_real_counts_configured_links_and_the_actual_administrator(): void
    {
        config(['admin.timezone' => 'America/Chicago']);
        $this->travelTo(now('UTC')->setDate(2026, 12, 3)->setTime(21, 0));

        $owner = Administrator::factory()->owner()->create(['name' => 'Site Owner']);
        $this->actingAs($owner, 'admin')->withSession(['admin.session_version' => 0]);

        $response = $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Good afternoon, Site Owner')
            ->assertSee('Thu, Dec 3, 2026')
            ->assertSee('Not configured')
            ->assertSee('5 of 6 checks complete')
            ->assertSee('Testimonials available · verify publication authorization')
            ->assertSee('No content updates yet')
            ->assertSee('href="'.route('admin.insurance.index').'"', false)
            ->assertDontSee('SEO Management')
            ->assertDontSee('Google Reviews')
            ->assertDontSee('Upcoming')
            ->assertDontSee('2,846')
            ->assertHeaderContains('Cache-Control', 'no-store');

        $this->assertSame(19, $response->viewData('publishedPages'));
        $this->assertSame(count(File::allFiles(public_path('images'))), $response->viewData('mediaFiles'));
        $this->assertSame(83, $response->viewData('completion'));
    }

    public function test_dashboard_flags_missing_technical_configuration_and_insurance_content(): void
    {
        config(['tebra.portal_url' => 'https://unrelated.example.test', 'practice.insurance_providers' => []]);
        $editor = Administrator::factory()->create();
        $this->actingAs($editor, 'admin')->withSession(['admin.session_version' => 0]);

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Configuration needed')->assertSee('Content missing')
            ->assertSee('3 of 6 checks complete');
    }

    public function test_recent_updates_show_real_content_activity_without_account_security_records(): void
    {
        $editor = Administrator::factory()->create(['name' => 'Content Editor']);

        AdminActivity::record('Published revision', 'Homepage', $editor, 'published', isContent: true);
        AdminActivity::record('Saved draft', 'Office Fees & Policies', $editor, 'draft', isContent: true);
        AdminActivity::record('Changed password', 'Account Security', $editor);

        $this->actingAs($editor, 'admin')->withSession(['admin.session_version' => 0]);
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Saved draft by Content Editor', 'Draft', 'Published revision by Content Editor', 'Published'])
            ->assertDontSee('Changed password');
    }

    public function test_preview_reuses_the_public_homepage_without_loading_third_party_embeds_or_admin_assets(): void
    {
        $editor = Administrator::factory()->create();
        $this->actingAs($editor, 'admin')->withSession(['admin.session_version' => 0]);

        $this->get(route('admin.preview'))->assertOk()->assertViewIs('home')
            ->assertSee('Personalized, Evidence-Based Psychiatric Care')
            ->assertSee('images/home/hero-mountains.webp')
            ->assertSee('Accepted Insurance')
            ->assertDontSee('Google Map showing Falola Psychiatry Practice')
            ->assertDontSee('admin.js')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeaderContains('Content-Security-Policy', "form-action 'none'");

        $this->get(route('home'))->assertOk()
            ->assertSee('Google Map showing Falola Psychiatry Practice')
            ->assertDontSee('Website Administration');
    }
}
