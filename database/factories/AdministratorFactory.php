<?php

namespace Database\Factories;

use App\Models\Administrator;
use App\Support\AdminRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<Administrator> */
class AdministratorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make(bin2hex(random_bytes(24))),
            'role' => AdminRole::Editor,
        ];
    }

    public function owner(): static
    {
        return $this->state(['role' => AdminRole::Owner]);
    }
}
