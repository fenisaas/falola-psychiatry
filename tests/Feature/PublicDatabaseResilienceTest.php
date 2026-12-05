<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicDatabaseResilienceTest extends TestCase
{
    use RefreshDatabase;

    private ?string $originalConnection = null;

    protected function tearDown(): void
    {
        if ($this->originalConnection !== null) {
            DB::setDefaultConnection($this->originalConnection);
        }

        parent::tearDown();
    }

    public function test_static_public_routes_do_not_start_a_database_session_during_an_outage(): void
    {
        $this->disconnectDatabase();

        foreach (['/contact', '/appointments', '/patient-portal'] as $path) {
            $this->get($path)->assertServiceUnavailable()->assertCookieMissing(config('session.cookie'));
        }

        $this->get('/appointments')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('/contact')->assertSee('Get in Touch');
    }

    public function test_cms_pages_and_public_media_return_a_sanitized_service_unavailable_response_during_an_outage(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $this->artisan('cms:initialize-testimonials')->assertSuccessful();
        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $published = $page->publishedRevision;
        $sections = $published->sections;
        $sections[0]['fields']['heading'] = 'Previously published production content';
        $published->forceFill(['sections' => $sections])->save();
        $this->get('/')->assertOk()->assertSee('Previously published production content');

        $this->disconnectDatabase();

        foreach (['/', '/about', '/services', '/services/adhd', '/telepsychiatry', '/patient-information', '/office-fees-policies', '/cms-media/42'] as $path) {
            $this->get($path)
                ->assertServiceUnavailable()
                ->assertCookieMissing(config('session.cookie'))
                ->assertHeader('Retry-After', '60')
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('This page is temporarily unavailable')
                ->assertSee('Contact the Practice')
                ->assertDontSee('SQLSTATE')
                ->assertDontSee('database-outage.sqlite')
                ->assertDontSee('Previously published production content')
                ->assertDontSee('Personalized, Evidence-Based Psychiatric Care');
        }
    }

    public function test_admin_requests_keep_database_session_and_authentication_protection(): void
    {
        config(['session.driver' => 'database']);

        $this->get('/contact')->assertOk()->assertCookieMissing(config('session.cookie'));
        $this->assertDatabaseEmpty('sessions');

        $this->get('/admin/login')->assertOk()
            ->assertCookie(config('session.cookie'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertDatabaseCount('sessions', 1);
        $this->get('/admin')->assertRedirectToRoute('admin.login');

        $this->disconnectDatabase();

        $this->get('/admin/login')->assertInternalServerError()->assertDontSee('SQLSTATE');
        $this->get('/admin')->assertInternalServerError();
        $this->post('/admin/login')->assertInternalServerError();
    }

    public function test_approved_content_can_be_used_when_the_database_confirms_no_published_revision(): void
    {
        $this->artisan('cms:initialize-homepage')->assertSuccessful();
        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $published = $page->publishedRevision;
        $sections = $published->sections;
        $sections[0]['fields']['heading'] = 'A heading that is only in the draft';
        $published->forceFill(['status' => 'draft', 'sections' => $sections])->save();

        $this->get('/')->assertOk()
            ->assertSee('Personalized, Evidence-Based Psychiatric Care')
            ->assertDontSee('A heading that is only in the draft');
    }

    private function disconnectDatabase(): void
    {
        $this->originalConnection = DB::getDefaultConnection();

        config([
            'app.debug' => false,
            'session.driver' => 'database',
            'session.connection' => 'unavailable',
            'database.default' => 'unavailable',
            'database.connections.unavailable' => [
                'driver' => 'sqlite',
                'database' => storage_path('database-outage.sqlite'),
            ],
        ]);
        $this->app->forgetInstance('session.store');
        $this->app['session']->forgetDrivers();
    }
}
