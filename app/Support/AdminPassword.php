<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

final class AdminPassword
{
    /** @return array<int, string|Password|Closure> */
    public static function rules(): array
    {
        return [
            'bail',
            'required',
            'string',
            Password::min(15)->max(72),
            function (string $attribute, string $value, Closure $fail): void {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Use a password of at most 72 bytes without null characters.');
                }
            },
        ];
    }

    public static function prompt(string $label): string
    {
        $password = password(
            $label,
            required: true,
            validate: fn (string $value): ?string => Validator::make(['password' => $value], ['password' => self::rules()])
                ->errors()->first('password') ?: null,
            hint: 'Use at least 15 characters.',
        );

        password('Confirm '.$label, required: true, validate: fn (string $value): ?string => hash_equals($password, $value)
            ? null
            : 'The passwords must match.');

        return $password;
    }
}
