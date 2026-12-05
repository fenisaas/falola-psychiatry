<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class InitialOwnerRegistration
{
    public function __construct(private AdministratorAccounts $accounts) {}

    public function initialize(): string
    {
        return $this->accounts->synchronized(function (): string {
            $outstanding = $this->unclaimed();

            if ($this->accounts->initialOwnerEstablished()) {
                DB::table('administrator_account_lock')->where('id', 1)->whereNull('initial_owner_established_at')
                    ->update(['initial_owner_established_at' => now()]);
                $outstanding->update(['invalidated_at' => now()]);

                return 'Initial Owner registration is permanently closed.';
            }

            $authorization = $this->deploymentAuthorization();
            if ($authorization === null) {
                $outstanding->update(['invalidated_at' => now()]);

                return 'Initial Owner registration has no deployment authorization.';
            }

            $previous = DB::table('initial_owner_authorizations')->where('token_hash', $authorization['token_hash'])->first();
            if ($previous !== null && $previous->email !== $authorization['email']) {
                throw new ReleaseFailure('An existing initial Owner authorization cannot be assigned to a different email.');
            }

            $outstanding->where('token_hash', '<>', $authorization['token_hash'])->update(['invalidated_at' => now()]);
            if ($previous === null) {
                $activated = now();
                DB::table('initial_owner_authorizations')->insert($authorization + [
                    'activated_at' => $activated,
                    'expires_at' => $activated->copy()->addHours(24),
                ]);
            }

            return $this->available() === null
                ? 'Initial Owner registration is unavailable. Check authorization expiry, revocation, and session storage.'
                : 'Initial Owner registration is awaiting browser setup.';
        });
    }

    public function available(?int $authorizationId = null): ?object
    {
        if (config('session.driver') === 'cookie' || (app()->isProduction() && config('session.driver') === 'array')
            || $this->accounts->initialOwnerEstablished()) {
            return null;
        }

        return $this->unclaimed()->where('expires_at', '>', now())
            ->when($authorizationId !== null, fn (Builder $query) => $query->where('id', $authorizationId))
            ->first(['id', 'email', 'token_hash']);
    }

    public function complete(int $authorizationId, int $verifiedUntil, string $name, #[\SensitiveParameter] string $password): void
    {
        $this->accounts->synchronized(function () use ($authorizationId, $verifiedUntil, $name, $password): void {
            $authorization = $this->available($authorizationId);
            abort_if($authorization === null || $verifiedUntil <= now()->timestamp, 404);

            $this->accounts->createInitialOwner($name, $authorization->email, $password, viaBrowser: true);
            abort_unless($this->unclaimed()->where('id', $authorizationId)->update(['consumed_at' => now()]) === 1, 404);
            $this->unclaimed()->update(['invalidated_at' => now()]);
        });
    }

    private function unclaimed(): Builder
    {
        return DB::table('initial_owner_authorizations')->whereNull('consumed_at')->whereNull('invalidated_at');
    }

    /** @return array{email: string, token_hash: string}|null */
    private function deploymentAuthorization(): ?array
    {
        $path = config('production.initial_owner_authorization');
        if (! is_file($path)) {
            return null;
        }

        $authorization = is_readable($path) ? json_decode((string) file_get_contents($path, length: 4096), true) : null;
        if (! is_array($authorization) || count($authorization) !== 2
            || ! is_string($authorization['email'] ?? null) || strlen($authorization['email']) > 254
            || ! filter_var($authorization['email'], FILTER_VALIDATE_EMAIL)
            || ! is_string($authorization['token_hash'] ?? null) || ! preg_match('/\A[a-f0-9]{64}\z/', $authorization['token_hash'])) {
            throw new ReleaseFailure('The initial Owner deployment authorization is invalid.');
        }

        return ['email' => strtolower($authorization['email']), 'token_hash' => $authorization['token_hash']];
    }
}
