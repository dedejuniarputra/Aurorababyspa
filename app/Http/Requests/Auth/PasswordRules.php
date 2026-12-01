<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Validation\Rules;

class PasswordRules
{
    /**
     * Shared strong-password validation rules aligned with the client checklist.
     *
     * @return array<int, mixed>
     */
    public static function rules(bool $confirmed = false): array
    {
        $rules = [
            'required',
            'string',
            Rules\Password::min(8)->numbers(),
            'max:20',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! preg_match('/[^a-zA-Z0-9\s]/', $value)) {
                    $fail('Kata sandi harus mengandung minimal 1 spesial character (.,#$!).');
                }
            },
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }

    /**
     * Indonesian error messages for shared password rules.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi maksimal 20 karakter.',
            'password.numbers' => 'Kata sandi harus mengandung minimal 1 digit angka.',
            'password.confirmed' => 'Kata sandi tidak cocok.',
        ];
    }
}

