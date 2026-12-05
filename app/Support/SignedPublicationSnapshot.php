<?php

namespace App\Support;

use Closure;
use JsonException;

abstract class SignedPublicationSnapshot
{
    protected const DIRECTORY = '';

    protected const SIGNATURE_DOMAIN = '';

    protected const LABEL = '';

    private const MAX_BYTES = 12000;

    public function locked(Closure $callback, bool $wait = true): mixed
    {
        $directory = $this->directory();
        $file = @fopen($directory.'/publication.lock', 'c+b');
        if ($file === false) {
            throw $this->unavailable();
        }

        $deadline = hrtime(true) + ($wait ? 2_000_000_000 : 0);
        try {
            do {
                if (flock($file, LOCK_EX | LOCK_NB)) {
                    if (! @chmod($directory.'/publication.lock', 0600) || ! is_writable($directory)) {
                        throw $this->unavailable();
                    }

                    return $callback();
                }
                if (hrtime(true) >= $deadline) {
                    return null;
                }
                usleep(20_000);
            } while (true);
        } finally {
            fclose($file);
        }
    }

    public function pending(): void
    {
        $this->replace(['state' => 'pending']);
    }

    public function confirm(int $revision, array $content): void
    {
        $data = ['state' => 'confirmed', 'revision' => $revision, 'content' => $content];
        if ($revision < 1 || ! $this->validConfirmedPayload($data)) {
            throw $this->unavailable();
        }

        $this->replace($data);
    }

    public function confirmed(): ?array
    {
        $path = storage_path('app/private/'.static::DIRECTORY.'/publication.json');
        $raw = @file_get_contents($path, length: self::MAX_BYTES + 1);
        if ($raw === false || strlen($raw) > self::MAX_BYTES || ! $this->hasSigningKey()) {
            return null;
        }

        $envelope = json_decode($raw, true);
        if (! is_array($envelope) || ! is_string($envelope['payload'] ?? null) || ! is_string($envelope['signature'] ?? null)
            || ! hash_equals($this->signature($envelope['payload']), $envelope['signature'])) {
            return null;
        }

        $data = json_decode($envelope['payload'], true);

        return is_array($data) && ($data['state'] ?? null) === 'confirmed'
            && is_int($data['revision'] ?? null) && $data['revision'] > 0 && is_array($data['content'] ?? null)
            && $this->validConfirmedPayload($data) ? $data : null;
    }

    protected function validConfirmedPayload(array $data): bool
    {
        return true;
    }

    private function hasSigningKey(): bool
    {
        $key = config('app.key');

        return is_string($key) && trim($key) !== '';
    }

    public function hasHandoff(): bool
    {
        return is_file(storage_path('app/private/'.static::DIRECTORY.'/publication.json'));
    }

    private function replace(array $data): void
    {
        $directory = $this->directory();
        try {
            $payload = json_encode($data, JSON_THROW_ON_ERROR);
            $bytes = json_encode(['payload' => $payload, 'signature' => $this->signature($payload)], JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw $this->unavailable();
        }

        $temporary = $directory.'/'.bin2hex(random_bytes(16)).'.tmp';
        $file = @fopen($temporary, 'x+b');
        if ($file === false) {
            throw $this->unavailable();
        }

        try {
            if (! @chmod($temporary, 0600) || @fwrite($file, $bytes) !== strlen($bytes) || ! @fflush($file) || ! @fsync($file)
                || ! @rename($temporary, $directory.'/publication.json')) {
                throw $this->unavailable();
            }

            $parent = @fopen($directory, 'rb');
            if ($parent === false) {
                throw $this->unavailable();
            }
            try {
                if (! @fsync($parent)) {
                    throw $this->unavailable();
                }
            } finally {
                fclose($parent);
            }
        } finally {
            fclose($file);
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private function directory(): string
    {
        $root = storage_path('app/private');
        $directory = $root.'/'.static::DIRECTORY;
        if (! is_dir($root)) {
            throw $this->unavailable();
        }
        if (! is_dir($directory) && ! @mkdir($directory, 0700) && ! is_dir($directory)) {
            throw $this->unavailable();
        }
        $parent = @fopen($root, 'rb');
        if ($parent === false) {
            throw $this->unavailable();
        }
        try {
            if (! @fsync($parent)) {
                throw $this->unavailable();
            }
        } finally {
            fclose($parent);
        }

        return $directory;
    }

    private function signature(string $payload): string
    {
        $key = config('app.key');
        if (! $this->hasSigningKey()) {
            throw $this->unavailable();
        }

        return hash_hmac('sha256', static::SIGNATURE_DOMAIN."\n".$payload, $key);
    }

    private function unavailable(): ReleaseFailure
    {
        return new ReleaseFailure('The private '.static::LABEL.' publication file is unavailable. Check the persistent volume.');
    }
}
