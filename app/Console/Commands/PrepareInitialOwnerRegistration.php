<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class PrepareInitialOwnerRegistration extends Command
{
    protected $signature = 'admin:prepare-registration
        {--email= : The explicitly approved first Owner email address}
        {--token-file= : A new private file outside the repository}';

    protected $description = 'Prepare the first Owner setup token and hash-only deployment artifact locally';

    public function handle(): int
    {
        if (! app()->isLocal()) {
            $this->error('Prepare the initial Owner authorization in the local development environment.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->option('email')));
        if (strlen($email) > 254 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide the approved Owner email using --email.');

            return self::FAILURE;
        }

        $tokenPath = (string) $this->option('token-file');
        $parent = realpath(dirname($tokenPath));
        $repository = realpath(base_path());
        if ($tokenPath === '' || ! $parent || ! $repository || $parent === $repository
            || str_starts_with($parent, $repository.DIRECTORY_SEPARATOR)) {
            $this->error('Choose a new token file in an existing private directory outside the repository.');

            return self::FAILURE;
        }

        $tokenPath = $parent.DIRECTORY_SEPARATOR.basename($tokenPath);
        $artifact = config('production.initial_owner_authorization');
        if (file_exists($artifact) || file_exists($tokenPath)) {
            $this->error('Choose a new token file and remove any previous deployment authorization before generating a replacement.');

            return self::FAILURE;
        }

        try {
            $token = bin2hex(random_bytes(32));
            $this->writeNewFile($tokenPath, $token.PHP_EOL, 0600);

            try {
                $authorization = ['email' => $email, 'token_hash' => hash('sha256', $token)];
                $this->writeNewFile($artifact, json_encode($authorization, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL, 0644);
            } catch (Throwable $exception) {
                @unlink($tokenPath);
                throw $exception;
            }
        } catch (Throwable) {
            $this->error('Could not create the authorization files. Check local paths and write permissions.');

            return self::FAILURE;
        }

        $this->info('The hash-only deployment authorization and the separate private token file were created.');

        return self::SUCCESS;
    }

    private function writeNewFile(string $path, #[\SensitiveParameter] string $contents, int $permissions): void
    {
        $mask = umask(0077);
        try {
            $file = @fopen($path, 'xb');
        } finally {
            umask($mask);
        }

        if ($file === false) {
            throw new RuntimeException('Unable to create a new file.');
        }

        $complete = false;
        try {
            $complete = @fwrite($file, $contents) === strlen($contents) && @fflush($file) && @chmod($path, $permissions);
        } finally {
            fclose($file);
            if (! $complete) {
                @unlink($path);
            }
        }

        if (! $complete) {
            throw new RuntimeException('Unable to save the new file.');
        }
    }
}
