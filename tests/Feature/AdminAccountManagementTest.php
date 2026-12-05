<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Support\AdminRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'some long file privacy password';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_an_initial_owner_is_created_interactively_and_only_once(): void
    {
        $this->artisan('admin:create-owner', ['--no-interaction' => true])
            ->expectsOutputToContain('interactive terminal')
            ->assertFailed();

        $this->artisan('admin:create-owner')
            ->expectsQuestion('Owner name', 'Website Owner')
            ->expectsQuestion('Owner email address', 'owner@example.test')
            ->expectsQuestion('Owner password', self::PASSWORD)
            ->expectsQuestion('Confirm Owner password', self::PASSWORD)
            ->doesntExpectOutputToContain(self::PASSWORD)
            ->expectsOutputToContain('Owner created.')
            ->assertSuccessful();

        $owner = Administrator::query()->sole();
        $this->assertSame(AdminRole::Owner, $owner->role);
        $this->assertTrue($owner->active);
        $this->assertTrue(Hash::check(self::PASSWORD, $owner->password));
        $this->assertDatabaseHas('admin_activities', ['actor_name' => 'Artisan', 'action' => 'Created initial owner']);

        $this->artisan('admin:create-owner')
            ->expectsOutputToContain('An owner account already exists.')
            ->assertFailed();
    }

    public function test_a_terminal_operator_can_recover_a_password_when_mail_is_unavailable(): void
    {
        $administrator = Administrator::factory()->owner()->create([
            'two_factor_secret' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',
        ]);

        $this->artisan('admin:reset-password')
            ->expectsQuestion('Administrator email address', $administrator->email)
            ->expectsQuestion('New password', self::PASSWORD)
            ->expectsQuestion('Confirm New password', self::PASSWORD)
            ->doesntExpectOutputToContain(self::PASSWORD)
            ->assertSuccessful();

        $this->assertTrue(Hash::check(self::PASSWORD, $administrator->refresh()->password));
        $this->assertNotNull($administrator->two_factor_secret);
        $this->assertSame(1, $administrator->session_version);
        $this->assertDatabaseHas('admin_activities', [
            'actor_name' => 'Artisan',
            'action' => "Reset password for administrator #{$administrator->id}",
        ]);
    }

    public function test_an_editor_has_content_access_and_cannot_manage_users_or_view_sensitive_activity(): void
    {
        $editor = Administrator::factory()->create();
        $owner = Administrator::factory()->owner()->create();
        $this->actingAs($editor, 'admin')->withSession(['admin.session_version' => 0]);

        $this->assertTrue(Gate::forUser($editor)->allows('manage-website-content'));
        $this->assertFalse(Gate::forUser($editor)->allows('manage-sensitive-settings'));
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Admin Users')
            ->assertSee('href="'.route('admin.appointment-integration.edit').'"', false)
            ->assertSee('href="'.route('admin.contact-information.edit').'"', false)
            ->assertSee('href="'.route('admin.website-settings.edit').'"', false);
        $this->postJson(route('admin.appointment-integration.publish'), [])->assertForbidden();
        $this->postJson(route('admin.contact-information.publish'), [])->assertForbidden();
        $this->postJson(route('admin.website-settings.publish'), [])->assertForbidden();
        $this->get(route('admin.preview'))->assertOk();
        $this->get(route('admin.administrators.index'))->assertForbidden();
        $this->post(route('admin.administrators.store'), [])->assertForbidden();
        $this->patch(route('admin.administrators.update', $owner), ['role' => 'editor', 'active' => false])->assertForbidden();
        $this->get(route('admin.activity.index'))->assertForbidden();
    }

    public function test_an_owner_can_create_an_editor_whose_temporary_password_must_be_changed(): void
    {
        $owner = Administrator::factory()->owner()->create();
        $this->actingAs($owner, 'admin')->withSession(['admin.session_version' => 0]);

        $this->get(route('admin.administrators.index'))->assertOk()->assertSee($owner->name);
        $this->get(route('admin.administrators.create'))->assertOk()->assertSee('Temporary password');
        $this->post(route('admin.administrators.store'), [
            'name' => 'Website Editor',
            'email' => 'EDITOR@example.test',
            'role' => 'editor',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirectToRoute('admin.administrators.index');

        $editor = Administrator::query()->where('email', 'editor@example.test')->sole();
        $this->assertTrue($editor->must_change_password);
        $this->assertSame(AdminRole::Editor, $editor->role);
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $owner->id, 'action' => 'Created an administrator account']);

        $this->post(route('admin.logout'));
        $this->post(route('admin.login.store'), ['email' => $editor->email, 'password' => self::PASSWORD])
            ->assertRedirectToRoute('admin.profile');
        $this->get(route('admin.preview'))->assertRedirectToRoute('admin.profile');
        $this->get(route('admin.profile'))->assertOk()->assertSee('Set a new password to activate your account');

        $this->put(route('admin.profile.password'), [
            'current_password' => self::PASSWORD,
            'password' => 'new editor website passphrase',
            'password_confirmation' => 'new editor website passphrase',
        ])->assertRedirectToRoute('admin.profile')->assertSessionHas('admin.session_version', 1);
        $this->assertFalse($editor->refresh()->must_change_password);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_the_last_active_owner_cannot_be_demoted_or_deactivated(): void
    {
        $owner = Administrator::factory()->owner()->create();
        Administrator::factory()->owner()->create(['active' => false]);
        Administrator::factory()->owner()->create(['must_change_password' => true]);
        $this->actingAs($owner, 'admin')->withSession(['admin.session_version' => 0]);

        foreach ([['role' => 'editor', 'active' => true], ['role' => 'owner', 'active' => false]] as $access) {
            $this->from(route('admin.administrators.edit', $owner))->patch(route('admin.administrators.update', $owner), $access)
                ->assertSessionHasErrors('role');
        }

        $this->assertTrue($owner->refresh()->active);
        $this->assertSame(AdminRole::Owner, $owner->role);
        $this->assertDatabaseEmpty('admin_activities');
    }

    public function test_an_owner_can_change_other_administrators_access_and_old_sessions_are_revoked(): void
    {
        $owner = Administrator::factory()->owner()->create();
        $otherOwner = Administrator::factory()->owner()->create();
        $this->actingAs($owner, 'admin')->withSession(['admin.session_version' => 0]);

        $this->patch(route('admin.administrators.update', $otherOwner), ['role' => 'editor', 'active' => true])
            ->assertRedirectToRoute('admin.administrators.index');
        $this->assertSame(AdminRole::Editor, $otherOwner->refresh()->role);
        $this->assertSame(1, $otherOwner->session_version);
        $this->get(route('admin.activity.index'))->assertOk()->assertSee('Set administrator');
        $this->assertDatabaseHas('admin_activities', ['administrator_id' => $owner->id, 'subject' => 'Admin Users']);

        $this->actingAs($otherOwner, 'admin')->withSession(['admin.session_version' => 0]);
        $this->get(route('admin.dashboard'))->assertRedirectToRoute('admin.login');
        $this->assertGuest('admin');
    }

    public function test_an_administrator_can_update_their_display_name_and_logging_escapes_it(): void
    {
        $administrator = Administrator::factory()->owner()->create();
        $this->actingAs($administrator, 'admin')->withSession(['admin.session_version' => 0]);

        $this->patch(route('admin.profile.update'), ['name' => '<script>alert(1)</script>'])
            ->assertRedirectToRoute('admin.profile');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('admin.activity.index'))->assertOk()->assertSee('Updated profile name')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
