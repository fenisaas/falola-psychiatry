<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\User;
use App\Notifications\AdministratorPasswordReset;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'faithful violet passphrase';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_cannot_access_admin_routes_and_registration_is_unavailable(): void
    {
        foreach (['/admin', '/admin/profile', '/admin/preview', '/admin/administrators', '/admin/activity'] as $path) {
            $this->get($path)->assertRedirectToRoute('admin.login');
        }

        $this->get('/admin/login')->assertOk()->assertSee('Administrator sign in')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register')->assertNotFound();
    }

    public function test_active_administrator_can_sign_in_and_logout_with_session_rotation(): void
    {
        $administrator = Administrator::factory()->create(['password' => self::PASSWORD]);

        $this->get(route('admin.login'))->assertOk();
        $guestSessionId = session()->getId();
        $guestToken = session()->token();

        $this->post(route('admin.login.store'), $this->credentials($administrator))
            ->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($administrator, 'admin');
        $this->assertNotSame($guestSessionId, session()->getId());
        $this->assertNotSame($guestToken, session()->token());
        $authenticatedSession = session()->getId();

        $this->get(route('admin.dashboard'))->assertOk()->assertSee($administrator->name);
        $this->get('/admin/logout')->assertMethodNotAllowed();
        $this->post(route('admin.logout'))->assertRedirectToRoute('admin.login');
        $this->assertGuest('admin');
        $this->assertNotSame($authenticatedSession, session()->getId());
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');

        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $administrator->id, 'action' => 'Signed in']);
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $administrator->id, 'action' => 'Signed out']);
    }

    public function test_inactive_administrators_and_public_users_cannot_sign_in(): void
    {
        $inactive = Administrator::factory()->create(['active' => false, 'password' => self::PASSWORD]);
        $publicUser = User::factory()->create(['password' => self::PASSWORD]);

        foreach ([$inactive->email, $publicUser->email] as $email) {
            $this->from(route('admin.login'))->post(route('admin.login.store'), ['email' => $email, 'password' => self::PASSWORD])
                ->assertRedirectToRoute('admin.login')->assertSessionHasErrors('email')->assertSessionMissing('_old_input.password');
        }

        $this->assertGuest('admin');
        $this->assertDatabaseEmpty('admin_activities');
    }

    public function test_sign_in_attempts_are_rate_limited(): void
    {
        $administrator = Administrator::factory()->create(['password' => self::PASSWORD]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.store'), [...$this->credentials($administrator), 'password' => 'incorrect'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.store'), [
            ...$this->credentials($administrator),
            'email' => strtoupper($administrator->email),
        ])->assertTooManyRequests();
        $this->assertGuest('admin');

        $this->travel(61)->seconds();
        $this->post(route('admin.login.store'), $this->credentials($administrator))
            ->assertRedirectToRoute('admin.dashboard');
    }

    public function test_email_reset_is_unavailable_with_a_non_delivering_mailer(): void
    {
        config(['admin.password_reset_enabled' => true, 'mail.default' => 'log']);
        Notification::fake();
        $administrator = Administrator::factory()->create();

        $this->get(route('admin.password.request'))->assertOk()->assertSee('Email password reset is unavailable');
        $this->post(route('admin.password.email'), ['email' => $administrator->email])
            ->assertRedirectToRoute('admin.password.request');

        Notification::assertNothingSent();
        $this->assertDatabaseEmpty('administrator_password_reset_tokens');
    }

    public function test_password_reset_uses_the_admin_broker_and_a_single_use_token(): void
    {
        config(['admin.password_reset_enabled' => true, 'mail.default' => 'smtp', 'mail.from.address' => 'website@example.test']);
        Notification::fake();
        $administrator = Administrator::factory()->create([
            'password' => self::PASSWORD,
            'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
        ]);

        $this->post(route('admin.password.email'), ['email' => 'unknown@example.test'])
            ->assertSessionHas('status', 'If an active account matches that email address, a reset link will be sent.');
        Notification::assertNothingSent();

        $this->post(route('admin.password.email'), ['email' => $administrator->email])
            ->assertRedirectToRoute('admin.password.request')
            ->assertSessionHas('status', 'If an active account matches that email address, a reset link will be sent.');

        $notification = Notification::sent($administrator, AdministratorPasswordReset::class)->sole();
        $resetUrl = $notification->toMail($administrator)->actionUrl;
        $this->get($resetUrl)->assertOk()->assertSee('Choose a new password')->assertHeader('Referrer-Policy', 'no-referrer');
        $data = [
            'email' => $administrator->email,
            'token' => $notification->token,
            'password' => 'replacement forest passphrase',
            'password_confirmation' => 'replacement forest passphrase',
        ];

        $this->post(route('admin.password.update'), $data)->assertRedirectToRoute('admin.login');
        $this->assertGuest('admin');
        $this->assertTrue(Hash::check($data['password'], $administrator->refresh()->password));
        $this->assertNotNull($administrator->two_factor_secret);
        $this->assertSame(1, $administrator->session_version);
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $administrator->id, 'action' => 'Reset password']);
        $this->assertDatabaseEmpty('administrator_password_reset_tokens');
        $this->assertDatabaseEmpty('password_reset_tokens');

        $this->from($resetUrl)->post(route('admin.password.update'), $data)->assertSessionHasErrors('email')
            ->assertSessionMissing('_old_input.token')->assertSessionMissing('_old_input.password');
    }

    public function test_password_reset_rejects_public_user_tokens_and_expired_admin_tokens(): void
    {
        $publicUser = User::factory()->create();
        $administrator = Administrator::factory()->create();
        $publicToken = Password::broker('users')->createToken($publicUser);
        $adminToken = Password::broker('administrators')->createToken($administrator);
        $this->travel(31)->minutes();

        foreach ([[$publicUser->email, $publicToken], [$administrator->email, $adminToken]] as [$email, $token]) {
            $this->post(route('admin.password.update'), [
                'email' => $email,
                'token' => $token,
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])->assertSessionHasErrors('email');
        }
    }

    public function test_two_factor_setup_is_confirmed_before_sign_in_requires_a_second_factor(): void
    {
        $administrator = Administrator::factory()->owner()->create(['password' => self::PASSWORD]);
        $this->post(route('admin.login.store'), $this->credentials($administrator))->assertRedirectToRoute('admin.dashboard');

        $this->from(route('admin.profile'))->post(route('admin.two-factor.start'), ['current_password' => 'incorrect'])
            ->assertSessionHasErrors('current_password', errorBag: 'security');
        $this->post(route('admin.two-factor.start'), ['current_password' => self::PASSWORD])
            ->assertRedirectToRoute('admin.two-factor.setup');

        $setup = $this->get(route('admin.two-factor.setup'))->assertOk();
        $secret = $setup->viewData('secret');
        $this->assertMatchesRegularExpression('/\A[A-Z2-7]{32}\z/', $secret);
        $this->assertNotSame($secret, session('admin.two_factor_setup.secret'));
        $this->assertNull($administrator->refresh()->two_factor_secret);

        $this->from(route('admin.two-factor.setup'))->post(route('admin.two-factor.confirm'), ['code' => 'invalid'])
            ->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');

        $confirmation = $this->post(route('admin.two-factor.confirm'), ['code' => $this->authenticatorCode($secret)])
            ->assertOk()->assertSee('Save your recovery codes')->assertHeaderContains('Cache-Control', 'no-store');
        $recoveryCodes = $confirmation->viewData('recoveryCodes');
        $this->assertCount(8, array_unique($recoveryCodes));
        $this->assertSame($secret, $administrator->refresh()->two_factor_secret);
        $this->assertNotSame($secret, $administrator->getRawOriginal('two_factor_secret'));
        $this->assertStringNotContainsString($recoveryCodes[0], $administrator->getRawOriginal('two_factor_recovery_codes'));

        $this->post(route('admin.logout'))->assertRedirectToRoute('admin.login');
        $this->post(route('admin.login.store'), $this->credentials($administrator))->assertRedirectToRoute('admin.challenge');
        $this->assertGuest('admin');
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->get(route('admin.challenge'))->assertOk()->assertSee('Verify your sign in');

        $this->post(route('admin.challenge.verify'), ['code' => $this->authenticatorCode($secret)])
            ->assertSessionHasErrors('code');
        $this->assertGuest('admin');

        $this->travel(31)->seconds();
        $this->post(route('admin.challenge.verify'), ['code' => $this->authenticatorCode($secret)])
            ->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($administrator, 'admin');

        $this->post(route('admin.logout'))->assertRedirectToRoute('admin.login');
        $this->post(route('admin.login.store'), $this->credentials($administrator))->assertRedirectToRoute('admin.challenge');
        $this->post(route('admin.challenge.verify'), ['code' => $recoveryCodes[0]])->assertRedirectToRoute('admin.dashboard');
        $this->assertCount(7, $administrator->refresh()->two_factor_recovery_codes);
        $this->post(route('admin.logout'))->assertRedirectToRoute('admin.login');
        $this->post(route('admin.login.store'), $this->credentials($administrator))->assertRedirectToRoute('admin.challenge');
        $this->post(route('admin.challenge.verify'), ['code' => $recoveryCodes[0]])->assertSessionHasErrors('code');

        $this->assertGuest('admin');
        $this->assertDatabaseMissing('admin_activities', ['action' => $recoveryCodes[0]]);
    }

    public function test_two_factor_challenge_attempts_are_limited_and_the_challenge_expires(): void
    {
        $administrator = Administrator::factory()->create([
            'password' => self::PASSWORD,
            'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
        ]);

        $this->post(route('admin.login.store'), $this->credentials($administrator))->assertRedirectToRoute('admin.challenge');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.challenge.verify'), ['code' => 'wrong recovery code'])->assertSessionHasErrors('code');
        }

        $this->post(route('admin.challenge.verify'), ['code' => $this->authenticatorCode($administrator->two_factor_secret)])
            ->assertTooManyRequests();
        $this->travel(6)->minutes();
        $this->get(route('admin.challenge'))->assertRedirectToRoute('admin.login')->assertSessionMissing('admin.challenge');
        $this->assertGuest('admin');
    }

    public function test_disabling_two_factor_requires_password_and_second_factor_and_revokes_old_sessions(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $administrator = Administrator::factory()->create(['password' => self::PASSWORD, 'two_factor_secret' => $secret]);
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => 0]);

        $this->from(route('admin.profile'))->delete(route('admin.two-factor.destroy'), [
            'current_password' => self::PASSWORD,
            'code' => 'incorrect',
        ])->assertSessionHasErrors('code', errorBag: 'security');
        $this->assertNotNull($administrator->refresh()->two_factor_secret);

        $this->delete(route('admin.two-factor.destroy'), [
            'current_password' => self::PASSWORD,
            'code' => $this->authenticatorCode($secret),
        ])->assertRedirectToRoute('admin.profile')->assertSessionHas('admin.session_version', 1);
        $this->assertNull($administrator->refresh()->two_factor_secret);

        $this->withSession(['admin.session_version' => 0])->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->assertGuest('admin');
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $administrator->id, 'action' => 'Disabled two-factor authentication']);
    }

    public function test_totp_matches_an_rfc_6238_vector_and_rejects_replay(): void
    {
        $this->travelTo(now()->setTimestamp(59));
        $totp = app(Totp::class);
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame(1, $totp->matchingStep($secret, '287082'));
        $this->assertNull($totp->matchingStep($secret, '287082', lastStep: 1));
    }

    /** @return array{email: string, password: string} */
    private function credentials(Administrator $administrator): array
    {
        return ['email' => $administrator->email, 'password' => self::PASSWORD];
    }

    private function authenticatorCode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = implode('', array_map(
            fn (string $character): string => sprintf('%05b', strpos($alphabet, $character)),
            str_split($secret),
        ));
        $key = implode('', array_map(fn (string $byte): string => chr(bindec($byte)), str_split($bits, 8)));
        $time = intdiv(now()->timestamp, 30);
        $digest = hash_hmac('sha1', hex2bin(sprintf('%016x', $time)), $key, true);
        $offset = ord($digest[-1]) % 16;
        $value = unpack('N', substr($digest, $offset, 4))[1] % 2_147_483_648;

        return sprintf('%06d', $value % 1_000_000);
    }
}
