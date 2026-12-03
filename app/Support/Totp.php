<?php

namespace App\Support;

use App\Models\Administrator;

final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function newSecret(): string
    {
        $secret = '';

        for ($position = 0; $position < 32; $position++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public function matchingStep(#[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $code, ?int $lastStep = null): ?int
    {
        if (! preg_match('/\A[0-9]{6}\z/', $code)) {
            return null;
        }

        $step = intdiv(now()->getTimestamp(), 30);
        $key = $this->decodeSecret($secret);

        foreach ([$step, $step - 1, $step + 1] as $candidate) {
            if ($candidate > ($lastStep ?? -1) && hash_equals($this->codeForStep($key, $candidate), $code)) {
                return $candidate;
            }
        }

        return null;
    }

    /** Must run inside the administrator account transaction. */
    public function consume(Administrator $administrator, #[\SensitiveParameter] string $code): bool
    {
        $secret = $administrator->two_factor_secret;

        if ($secret === null) {
            return false;
        }

        $step = $this->matchingStep($secret, $code, $administrator->two_factor_last_step);

        if ($step !== null) {
            $administrator->two_factor_last_step = $step;
            $administrator->save();

            return true;
        }

        $recoveryCodes = $administrator->two_factor_recovery_codes ?? [];
        $recoveryHash = hash('sha256', strtolower(str_replace('-', '', $code)));

        foreach ($recoveryCodes as $index => $hash) {
            if (hash_equals($hash, $recoveryHash)) {
                unset($recoveryCodes[$index]);
                $administrator->two_factor_recovery_codes = array_values($recoveryCodes);
                $administrator->save();

                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    public function newRecoveryCodes(): array
    {
        return array_map(
            fn (): string => implode('-', str_split(bin2hex(random_bytes(12)), 6)),
            range(1, 8),
        );
    }

    private function decodeSecret(#[\SensitiveParameter] string $secret): string
    {
        $key = '';
        $buffer = 0;
        $bits = 0;

        foreach (str_split($secret) as $letter) {
            $buffer = ($buffer << 5) | strpos(self::ALPHABET, $letter);
            $bits += 5;

            if ($bits >= 8) {
                $bits -= 8;
                $key .= chr($buffer >> $bits);
                $buffer &= (1 << $bits) - 1;
            }
        }

        return $key;
    }

    private function codeForStep(#[\SensitiveParameter] string $key, int $step): string
    {
        $digest = hash_hmac('sha1', pack('J', $step), $key, binary: true);
        $offset = ord($digest[19]) & 0x0F;
        $truncated = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($truncated % 1_000_000), 6, '0', STR_PAD_LEFT);
    }
}
