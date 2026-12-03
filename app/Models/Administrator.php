<?php

namespace App\Models;

use App\Support\AdminRole;
use Database\Factories\AdministratorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_step', 'session_version'])]
class Administrator extends Authenticatable
{
    /** @use HasFactory<AdministratorFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'active' => true,
        'must_change_password' => false,
        'session_version' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => AdminRole::class,
            'active' => 'boolean',
            'must_change_password' => 'boolean',
            'session_version' => 'integer',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_last_step' => 'integer',
        ];
    }

    public function initials(): string
    {
        $name = Str::of($this->name)->squish()->replaceMatches('/\A(?:Dr|Mr|Mrs|Ms|Mx|Prof)\.?\s+/iu', '');
        $parts = $name->explode(' ');
        $initials = Str::substr($parts->first(), 0, 1);

        if ($parts->count() > 1) {
            $initials .= Str::substr($parts->last(), 0, 1);
        }

        return Str::upper($initials);
    }
}
