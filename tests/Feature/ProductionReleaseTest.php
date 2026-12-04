<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Notifications\AdministratorPasswordReset;
use App\Support\AdministratorAccounts;
use App\Support\AdminResetDelivery;
use App\Support\AdminRole;
use App\Support\CmsInitializers;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\ProvisionProductionOwner;
use App\Support\ReleaseFailure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ProductionReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_runtime_preflight_stops_the_release_before_initialization(): void
    {
        config(['app.debug' => true]);

        $this->artisan('release:prepare')
            ->expectsOutput('Release failed while runtime validation. Set APP_ENV=production, APP_DEBUG=false and SESSION_SECURE_COOKIE=true.')
            ->assertFailed();

        $this->assertDatabaseCount('cms_pages', 0);
        $this->assertDatabaseCount('administrators', 0);
    }

    public function test_registry_initializes_all_missing_modules_and_preserves_existing_history_when_a_module_is_added(): void
    {
        $cms = app(CmsInitializers::class);
        $this->assertSame(['home', 'about', 'services'], $cms->initializeMissing());

        $owner = Administrator::factory()->owner()->create();
        $page = CmsPage::query()->where('slug', 'home')->firstOrFail();
        $published = $page->publishedRevision;
        $content = app(HomepageContent::class)->unpack($published);
        $content['hero']['heading'] = 'An existing unpublished edit';
        $draft = app(CmsRevisions::class)->saveDraft($page, $owner, app(HomepageContent::class)->pack($content), $published->version());

        $this->app->make(Kernel::class)->registerCommand(new ClosureCommand('cms:initialize-fixture-module', function (): void {
            $fixture = CmsPage::query()->create(['slug' => 'fixture', 'title' => 'Fixture', 'layout' => 'fixture']);
            app(CmsRevisions::class)->initializePublished($fixture, [['key' => 'intro', 'fields' => ['heading' => 'Fixture module']]]);
        }));
        config(['cms.initializers.fixture' => 'cms:initialize-fixture-module']);

        $this->assertSame(['fixture'], $cms->initializeMissing());
        $this->assertSame([], $cms->initializeMissing());
        $this->assertSame($published->id, $page->fresh()->publishedRevision->id);
        $this->assertSame($draft->id, $page->fresh()->currentDraft->id);
        $this->assertSame('An existing unpublished edit', app(HomepageContent::class)->unpack($draft->fresh())['hero']['heading']);
        $this->assertDatabaseCount('administrators', 1);
        $this->assertDatabaseCount('cms_pages', 4);
        $this->assertDatabaseCount('cms_revisions', 5);
    }

    public function test_an_initializer_must_create_a_revision_to_satisfy_release_readiness(): void
    {
        $this->app->make(Kernel::class)->registerCommand(new ClosureCommand('cms:initialize-incomplete-fixture', function (): void {
            CmsPage::query()->create(['slug' => 'fixture', 'title' => 'Fixture', 'layout' => 'fixture']);
        }));
        config(['cms.initializers' => ['fixture' => 'cms:initialize-incomplete-fixture']]);

        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('CMS initialization failed for fixture.');

        app(CmsInitializers::class)->initializeMissing();
    }

    public function test_the_first_owner_requires_deployment_activation(): void
    {
        config(['production.owner.enabled' => false]);

        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('The first Owner needs explicit activation.');

        $this->ensureOwner();
    }

    public function test_the_owner_uses_a_single_use_reset_link_and_later_releases_preserve_the_account(): void
    {
        $this->configureActivation();
        Notification::fake();

        $this->assertTrue($this->ensureOwner());
        $owner = Administrator::query()->sole();
        $this->assertSame(AdminRole::Owner, $owner->role);
        $this->assertTrue($owner->must_change_password);

        $token = null;
        Notification::assertSentTo($owner, AdministratorPasswordReset::class, function (AdministratorPasswordReset $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $this->assertTrue(Password::broker('administrators')->tokenExists($owner, $token));
        $this->assertDatabaseMissing('administrator_password_reset_tokens', ['token' => $token]);

        $originalPassword = $owner->getAuthPassword();
        config(['production.owner.email' => 'different-owner@example.test']);

        $this->assertFalse($this->ensureOwner());
        $this->assertSame($originalPassword, $owner->fresh()->getAuthPassword());
        Notification::assertCount(1);
        $this->assertDatabaseCount('administrators', 1);

        $this->post(route('admin.password.update'), [
            'email' => $owner->email,
            'token' => $token,
            'password' => 'A different strong password 725!',
            'password_confirmation' => 'A different strong password 725!',
        ])->assertRedirectToRoute('admin.login');

        $this->assertFalse($owner->fresh()->must_change_password);
        $this->assertFalse(Password::broker('administrators')->tokenExists($owner, $token));
    }

    public function test_smtp_failure_can_be_retried_without_leaving_an_owner_or_token_behind(): void
    {
        $this->configureActivation();
        config(['mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 0, 'mail.mailers.smtp.url' => null]);

        try {
            $this->ensureOwner();
            $this->fail('An unavailable SMTP endpoint should block first-Owner provisioning.');
        } catch (ReleaseFailure $exception) {
            $this->assertStringContainsString('SMTP could not accept', $exception->getMessage());
        }

        $this->assertDatabaseCount('administrators', 0);
        $this->assertDatabaseCount('administrator_password_reset_tokens', 0);
        $this->assertDatabaseCount('admin_activities', 0);
    }

    public function test_a_database_with_inactive_administrators_requires_account_recovery(): void
    {
        Administrator::factory()->owner()->create(['active' => false]);
        $this->configureActivation();

        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('Existing administrator records have no active Owner.');

        $this->ensureOwner();
    }

    private function ensureOwner(): bool
    {
        return app(ProvisionProductionOwner::class)->ensureReady(app(AdministratorAccounts::class), app(AdminResetDelivery::class));
    }

    private function configureActivation(): void
    {
        config([
            'app.url' => 'https://falola.example.test',
            'production.owner.enabled' => true,
            'production.owner.name' => 'Release Owner',
            'production.owner.email' => 'release-owner@example.test',
            'admin.password_reset_enabled' => true,
            'mail.default' => 'smtp',
            'mail.from.address' => 'sender@example.test',
        ]);
    }
}
