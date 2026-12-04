<?php

namespace App\Support;

use App\Models\Administrator;
use App\Notifications\AdministratorPasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

final class ProvisionProductionOwner
{
    public function ensureReady(AdministratorAccounts $accounts, AdminResetDelivery $delivery): bool
    {
        return DB::transaction(function () use ($accounts, $delivery): bool {
            if (Administrator::query()->where('role', AdminRole::Owner->value)->where('active', true)->exists()) {
                return false;
            }

            if (Administrator::query()->exists()) {
                throw new ReleaseFailure('Existing administrator records have no active Owner. Use the verified account recovery procedure.');
            }

            if (config('production.owner.enabled') !== true) {
                throw new ReleaseFailure('The first Owner needs explicit activation. Set PRODUCTION_OWNER_BOOTSTRAP=true in Easypanel.');
            }

            $name = trim((string) config('production.owner.name'));
            $email = Str::lower(trim((string) config('production.owner.email')));

            if ($name === '' || Str::length($name) > 120 || strlen($email) > 254 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new ReleaseFailure('Set a valid PRODUCTION_OWNER_NAME and PRODUCTION_OWNER_EMAIL in Easypanel.');
            }

            if (config('mail.default') !== 'smtp' || ! $delivery->available()) {
                throw new ReleaseFailure('First Owner activation requires SMTP and enabled password recovery. Check MAIL_MAILER, mail settings, APP_URL and ADMIN_PASSWORD_RESET_ENABLED.');
            }

            $owner = $accounts->createInitialOwner($name, $email, Str::random(64), mustChangePassword: true);
            $token = Password::broker('administrators')->createToken($owner);

            try {
                $owner->notify(new AdministratorPasswordReset($token));
            } catch (Throwable) {
                throw new ReleaseFailure('SMTP could not accept the Owner activation email. Check the mail server, credentials and verified sender, then redeploy.');
            }

            return true;
        });
    }
}
