<?php

namespace App\Support;

use App\Models\AdminActivity;
use App\Models\Administrator;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

final class AdministratorAccounts
{
    /**
     * Serialize account changes with a write lock, including on SQLite where SELECT FOR UPDATE is unavailable.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function synchronized(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            DB::table('administrator_account_lock')->where('id', 1)->update(['id' => 1]);
            abort_unless(DB::table('administrator_account_lock')->where('id', 1)->exists(), 503);

            return $callback();
        }, attempts: 3);
    }

    public function initialOwnerEstablished(): bool
    {
        $state = DB::table('administrator_account_lock')->where('id', 1)->first(['initial_owner_established_at']);

        return $state === null || $state->initial_owner_established_at !== null || Administrator::query()->exists();
    }

    public function createInitialOwner(string $name, string $email, #[\SensitiveParameter] string $password, bool $viaBrowser = false): Administrator
    {
        return $this->synchronized(function () use ($name, $email, $password, $viaBrowser): Administrator {
            if ($this->initialOwnerEstablished()) {
                throw ValidationException::withMessages(['email' => 'Initial administrator setup is closed.']);
            }

            $owner = $this->create($name, $email, $password, AdminRole::Owner);
            DB::table('administrator_account_lock')->where('id', 1)->update(['initial_owner_established_at' => now()]);
            AdminActivity::record('Created initial owner', 'Admin Users', $viaBrowser ? $owner : null);

            return $owner;
        });
    }

    public function add(Administrator $actor, string $name, string $email, #[\SensitiveParameter] string $password, AdminRole $role): void
    {
        $this->synchronized(function () use ($actor, $name, $email, $password, $role): void {
            $this->requireActiveOwner($actor);

            if (Administrator::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['email' => 'That email address is already assigned to an administrator.']);
            }

            $this->create($name, $email, $password, $role, mustChangePassword: true);
            AdminActivity::record('Created an administrator account', 'Admin Users', $actor);
        });
    }

    public function updateAccess(Administrator $actor, Administrator $target, AdminRole $role, bool $active): void
    {
        $this->synchronized(function () use ($actor, $target, $role, $active): void {
            $this->requireActiveOwner($actor);
            $target->refresh();

            if ($target->role === AdminRole::Owner && $target->active && ($role !== AdminRole::Owner || ! $active)) {
                $hasAnotherOwner = Administrator::query()->whereKeyNot($target->getKey())
                    ->where('role', AdminRole::Owner->value)->where('active', true)
                    ->where('must_change_password', false)->exists();

                if (! $hasAnotherOwner) {
                    throw ValidationException::withMessages(['role' => 'Keep at least one active owner who has set their password.']);
                }
            }

            $target->role = $role;
            $target->active = $active;

            if ($target->isDirty()) {
                $target->session_version++;
                $target->save();
                Password::broker('administrators')->deleteToken($target);
                AdminActivity::record("Set administrator #{$target->getKey()} access to {$role->value} (".($active ? 'active' : 'inactive').')', 'Admin Users', $actor);
            }
        });
    }

    public function updatePassword(Administrator $administrator, #[\SensitiveParameter] string $password, string $action, bool $viaConsole = false): void
    {
        $administrator->password = $password;
        $administrator->must_change_password = false;
        $administrator->session_version++;
        $administrator->setRememberToken(null);
        $administrator->save();
        AdminActivity::record($action, 'Account Security', $viaConsole ? null : $administrator);
    }

    public function recoverPassword(string $email, #[\SensitiveParameter] string $password): void
    {
        $this->synchronized(function () use ($email, $password): void {
            $administrator = Administrator::query()->where('email', $email)->where('active', true)->first();

            if ($administrator === null) {
                throw ValidationException::withMessages(['email' => 'No active administrator matches that email address.']);
            }

            $this->updatePassword($administrator, $password, "Reset password for administrator #{$administrator->id}", viaConsole: true);
            Password::broker('administrators')->deleteToken($administrator);
        });
    }

    private function create(string $name, string $email, #[\SensitiveParameter] string $password, AdminRole $role, bool $mustChangePassword = false): Administrator
    {
        $administrator = new Administrator(['name' => $name, 'email' => $email, 'password' => $password]);
        $administrator->role = $role;
        $administrator->must_change_password = $mustChangePassword;
        $administrator->save();

        return $administrator;
    }

    private function requireActiveOwner(Administrator $actor): void
    {
        $current = Administrator::query()->findOrFail($actor->getKey());

        abort_unless($current->active && ! $current->must_change_password
            && $current->role === AdminRole::Owner && $current->session_version === $actor->session_version, 403);
    }
}
