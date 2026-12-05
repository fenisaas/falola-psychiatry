<?php

namespace App\Console\Commands;

use App\Models\Administrator;
use App\Support\AdministratorAccounts;
use App\Support\AdminPassword;
use App\Support\AdminRole;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\text;

class CreateAdministratorOwner extends Command
{
    protected $signature = 'admin:create-owner';

    protected $description = 'Interactively create the initial Falola Psychiatry website owner';

    public function handle(AdministratorAccounts $accounts): int
    {
        if (app()->isProduction()) {
            $this->error('Use the authorized browser setup for the first production Owner.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        if ($accounts->initialOwnerEstablished()) {
            $ownerExists = Administrator::query()->where('role', AdminRole::Owner->value)->exists();
            $this->error($ownerExists ? 'An owner account already exists.' : 'Initial administrator setup is closed.');

            return self::FAILURE;
        }

        $name = text('Owner name', required: true, validate: ['required', 'string', 'max:120'], transform: Str::trim(...));
        $email = text('Owner email address', required: true, validate: ['required', 'email', 'max:254', 'unique:administrators,email'], transform: Str::lower(...));
        $password = AdminPassword::prompt('Owner password');

        try {
            $accounts->createInitialOwner(Str::trim($name), Str::lower(Str::trim($email)), $password);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Owner created. Sign in at /admin/login and set up two-factor authentication in your profile.');

        return self::SUCCESS;
    }
}
