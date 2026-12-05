<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Support\AdminRole;
use App\Support\InitialOwnerRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class InitialOwnerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'first-owner@example.test';

    private const PASSWORD = 'Synthetic registration passphrase 704!';

    private string $authorizationDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorizationDirectory = sys_get_temp_dir().'/falola-registration-'.bin2hex(random_bytes(12));
        File::makeDirectory($this->authorizationDirectory, 0700);
        config([
            'production.initial_owner_authorization' => $this->authorizationDirectory.'/authorization.json',
            'admin.password_reset_enabled' => false,
            'mail.default' => 'log',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->authorizationDirectory);

        parent::tearDown();
    }

    public function test_unconfigured_installation_serves_the_website_and_rejects_all_registration_entry_points(): void
    {
        $this->assertStringContainsString('no deployment authorization', app(InitialOwnerRegistration::class)->initialize());

        $this->get('/')->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.register'))->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('Setup token');
        $this->verifyToken($this->token())->assertNotFound();
        $this->submit()->assertNotFound();
        $this->assertDatabaseEmpty('administrators');
    }

    public function test_authorized_registration_creates_a_single_owner_and_uses_the_existing_login_without_email(): void
    {
        Notification::fake();
        $this->authorize();
        $this->get(route('admin.register'))->assertOk()->assertSee('Verify setup token')->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee(self::EMAIL)->assertDontSee($this->token())->assertDontSee(hash('sha256', $this->token()));
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->submit()->assertNotFound();

        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register')->assertSessionMissing('_old_input.setup_token');
        $this->assertGuest('admin');
        $this->get(route('admin.register'))->assertOk()->assertSee(self::EMAIL)
            ->assertSee('Create administrator account')->assertDontSee($this->token())->assertDontSee(hash('sha256', $this->token()));
        $this->submit()->assertRedirectToRoute('admin.login')->assertSessionMissing('admin.initial_owner_registration');

        $owner = Administrator::query()->sole();
        $this->assertSame(self::EMAIL, $owner->email);
        $this->assertSame(AdminRole::Owner, $owner->role);
        $this->assertFalse($owner->must_change_password);
        $this->assertTrue(Hash::check(self::PASSWORD, $owner->password));
        $this->assertNotNull(DB::table('initial_owner_authorizations')->sole()->consumed_at);
        $this->assertNotNull(DB::table('administrator_account_lock')->sole()->initial_owner_established_at);
        $this->assertDatabaseHas('admin_activities', ['action' => 'Created initial owner', 'administrator_id' => $owner->id]);
        $this->assertDatabaseEmpty('administrator_password_reset_tokens');
        Notification::assertNothingSent();

        $this->get(route('admin.register'))->assertNotFound();
        $this->verifyToken($this->token())->assertNotFound();
        $this->submit()->assertNotFound();
        $this->post(route('admin.login.store'), ['email' => self::EMAIL, 'password' => self::PASSWORD])->assertRedirectToRoute('admin.dashboard');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($owner, 'admin');
    }

    public function test_invalid_tokens_have_generic_feedback_and_verification_attempts_are_throttled(): void
    {
        $this->authorize();
        $invalid = str_repeat('b', 64);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->verifyToken($invalid)->assertRedirectToRoute('admin.register')
                ->assertSessionHasErrors(['setup_token' => 'The setup token could not be verified.'])
                ->assertSessionMissing('_old_input.setup_token')->assertSessionMissing('admin.initial_owner_registration');
        }

        $this->verifyToken($this->token())->assertTooManyRequests()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseEmpty('administrators');
    }

    public function test_both_registration_posts_require_csrf_tokens(): void
    {
        $this->authorize();
        $this->get(route('admin.register'))->assertOk();
        $this->app->instance('env', 'local');

        $this->verifyToken($this->token())->assertStatus(419)->assertHeader('Cache-Control', 'no-store, private');
        $this->submit()->assertStatus(419)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertDatabaseEmpty('administrators');
    }

    public function test_verified_sessions_cannot_substitute_an_email_escalate_a_role_or_use_a_weak_password(): void
    {
        $this->authorize();
        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register');

        $this->from(route('admin.register'))->submit([
            'email' => 'other@example.test',
            'authorized_email' => 'substituted@example.test',
            'role' => 'editor',
            'password' => 'weak',
            'password_confirmation' => 'different',
            'setup_token' => $this->token(),
        ])->assertRedirectToRoute('admin.register')->assertSessionHasErrors(['email', 'authorized_email', 'role', 'password'])
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.password_confirmation')
            ->assertSessionMissing('_old_input.setup_token')->assertSessionMissing('_old_input.authorized_email');

        $this->get(route('admin.register'))->assertOk()->assertSee(self::EMAIL)->assertDontSee('substituted@example.test');
        $this->assertDatabaseEmpty('administrators');
        $this->assertNull(DB::table('initial_owner_authorizations')->sole()->consumed_at);
    }

    public function test_the_registration_session_expires_before_the_deployment_authorization(): void
    {
        $this->freezeTime();
        $this->authorize();
        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register');
        $this->travel(10)->minutes();

        $this->submit()->assertNotFound();
        $this->get(route('admin.register'))->assertOk()->assertSee('Verify setup token')->assertDontSee(self::EMAIL);
        $this->assertDatabaseEmpty('administrators');
    }

    public function test_expired_authorization_never_gains_more_time_after_a_repeat_initialization(): void
    {
        $this->freezeTime();
        $this->authorize();
        $before = DB::table('initial_owner_authorizations')->sole();
        $this->travel(1439)->minutes();
        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register');
        $this->travel(1)->minute();

        $this->assertStringContainsString('unavailable', app(InitialOwnerRegistration::class)->initialize());
        $this->assertEquals($before, DB::table('initial_owner_authorizations')->sole());
        $this->submit()->assertNotFound();
        $this->get(route('admin.register'))->assertNotFound();
        $this->verifyToken($this->token())->assertNotFound();
    }

    public function test_replacement_revokes_verified_sessions_and_a_rollback_does_not_reactivate_revoked_tokens(): void
    {
        $this->authorize();
        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register');

        $replacement = str_repeat('c', 64);
        $this->authorize($replacement);
        $this->submit()->assertNotFound();
        $this->verifyToken($this->token())->assertSessionHasErrors('setup_token');
        $this->verifyToken($replacement)->assertRedirectToRoute('admin.register');
        $this->get(route('admin.register'))->assertOk()->assertSee(self::EMAIL);

        $this->writeAuthorization($this->token());
        $this->assertStringContainsString('unavailable', app(InitialOwnerRegistration::class)->initialize());
        $this->get(route('admin.register'))->assertNotFound();
        $this->assertDatabaseCount('initial_owner_authorizations', 2);
        $this->assertSame(0, DB::table('initial_owner_authorizations')->whereNull('invalidated_at')->count());
    }

    public function test_removing_the_artifact_revokes_the_authorization_without_reopening_on_redeployment(): void
    {
        $this->authorize();
        File::delete(config('production.initial_owner_authorization'));
        app(InitialOwnerRegistration::class)->initialize();
        $this->writeAuthorization($this->token());

        $this->assertStringContainsString('unavailable', app(InitialOwnerRegistration::class)->initialize());
        $this->get(route('admin.register'))->assertNotFound();
        $this->assertNotNull(DB::table('initial_owner_authorizations')->sole()->invalidated_at);
    }

    public function test_account_transaction_failure_rolls_back_the_owner_marker_the_audit_and_consumption(): void
    {
        $this->authorize();
        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register');
        $failAudit = true;
        AdminActivity::created(function () use (&$failAudit): void {
            if ($failAudit) {
                throw new RuntimeException('Synthetic audit persistence failure.');
            }
        });

        $this->submit()->assertInternalServerError();

        $this->assertDatabaseEmpty('administrators');
        $this->assertDatabaseEmpty('admin_activities');
        $this->assertNull(DB::table('administrator_account_lock')->sole()->initial_owner_established_at);
        $this->assertNull(DB::table('initial_owner_authorizations')->sole()->consumed_at);
        $failAudit = false;
        $this->submit()->assertRedirectToRoute('admin.login');
        $this->assertDatabaseCount('administrators', 1);
    }

    public function test_new_authorizations_never_reopen_a_database_that_has_established_an_owner(): void
    {
        $this->authorize();
        $this->verifyToken($this->token())->assertRedirectToRoute('admin.register');
        $this->submit()->assertRedirectToRoute('admin.login');
        Administrator::query()->delete();

        $this->writeAuthorization(str_repeat('d', 64));

        $this->assertStringContainsString('permanently closed', app(InitialOwnerRegistration::class)->initialize());
        $this->get(route('admin.register'))->assertNotFound();
        $this->assertDatabaseCount('initial_owner_authorizations', 1);
        $this->assertDatabaseEmpty('administrators');
    }

    public function test_populated_databases_preserve_account_state_and_close_registration_even_without_an_active_owner(): void
    {
        $owner = Administrator::factory()->owner()->create(['active' => false, 'two_factor_secret' => 'Synthetic seed', 'session_version' => 4]);
        $editor = Administrator::factory()->create();
        AdminActivity::record('Existing activity', 'Account Security', $owner);
        $ownerBefore = $owner->fresh()->getAttributes();
        $editorBefore = $editor->fresh()->getAttributes();

        $this->writeAuthorization($this->token());
        $this->assertStringContainsString('permanently closed', app(InitialOwnerRegistration::class)->initialize());
        $this->get(route('admin.register'))->assertNotFound();
        $this->assertSame($ownerBefore, $owner->fresh()->getAttributes());
        $this->assertSame($editorBefore, $editor->fresh()->getAttributes());
        $this->assertDatabaseHas('admin_activities', ['action' => 'Existing activity', 'administrator_id' => $owner->id]);
        $this->assertDatabaseEmpty('initial_owner_authorizations');
        $this->assertNotNull(DB::table('administrator_account_lock')->sole()->initial_owner_established_at);
    }

    public function test_cookie_session_driver_cannot_be_used_for_registration_authorization(): void
    {
        $this->authorize();
        config(['session.driver' => 'cookie']);
        $this->get(route('admin.register'))->assertNotFound();
        $this->verifyToken($this->token())->assertNotFound();
    }

    public function test_local_generator_writes_a_private_token_and_a_separate_hash_only_artifact(): void
    {
        $this->app->instance('env', 'local');
        $privatePath = $this->authorizationDirectory.'/private-token';
        $artifact = config('production.initial_owner_authorization');

        $this->artisan('admin:prepare-registration', ['--email' => self::EMAIL, '--token-file' => base_path('private-token')])->assertFailed();
        $this->assertFileDoesNotExist($artifact);
        $this->artisan('admin:prepare-registration', ['--email' => self::EMAIL, '--token-file' => $privatePath])->assertSuccessful();

        $token = trim(File::get($privatePath));
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $token);
        $this->assertSame(0600, fileperms($privatePath) & 0777);
        $this->assertSame(['email' => self::EMAIL, 'token_hash' => hash('sha256', $token)], json_decode(File::get($artifact), true));
        $this->assertStringNotContainsString($token, File::get($artifact));
        $this->artisan('admin:prepare-registration', ['--email' => self::EMAIL, '--token-file' => $privatePath])->assertFailed();
        $this->assertSame($token, trim(File::get($privatePath)));
    }

    private function authorize(?string $token = null): void
    {
        $this->writeAuthorization($token ?? $this->token());
        $this->assertStringContainsString('awaiting browser setup', app(InitialOwnerRegistration::class)->initialize());
    }

    private function writeAuthorization(string $token): void
    {
        File::put(config('production.initial_owner_authorization'), json_encode([
            'email' => self::EMAIL,
            'token_hash' => hash('sha256', $token),
        ], JSON_THROW_ON_ERROR));
    }

    private function token(): string
    {
        return str_repeat('a', 64);
    }

    private function verifyToken(string $token): TestResponse
    {
        return $this->post(route('admin.register.verify'), ['setup_token' => $token]);
    }

    private function submit(array $input = []): TestResponse
    {
        return $this->post(route('admin.register.store'), $input + [
            'name' => 'Local First Owner',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ]);
    }
}
