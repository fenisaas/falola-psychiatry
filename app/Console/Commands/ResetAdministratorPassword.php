<?php

namespace App\Console\Commands;

use App\Support\AdministratorAccounts;
use App\Support\AdminPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\text;

class ResetAdministratorPassword extends Command
{
    protected $signature = 'admin:reset-password';

    protected $description = 'Interactively recover an administrator password when email delivery is unavailable';

    public function handle(AdministratorAccounts $accounts): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $email = text('Administrator email address', required: true, validate: ['required', 'email', 'max:254'], transform: Str::lower(...));
        $password = AdminPassword::prompt('New password');

        try {
            $accounts->recoverPassword(Str::lower(Str::trim($email)), $password);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Password reset. Existing sessions have been signed out.');

        return self::SUCCESS;
    }
}
