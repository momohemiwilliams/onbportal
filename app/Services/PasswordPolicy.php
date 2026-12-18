<?php

namespace App\Services;

use App\Models\LoginCount;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordPolicy
{
    public const DEFAULT_PASSWORD_AGE_DAYS = 30;
    public const DEFAULT_HISTORY_COUNT = 10;
    public const DEFAULT_MAX_FAILED_ATTEMPTS = 3;

    /**
     * Strong password validation rules:
     * - 8 to 128 characters
     * - At least one lowercase, uppercase, number, and special character
     */
    public static function rules(bool $confirmed = true): array
    {
        $rules = [
            'required',
            'string',
            'min:8',
            'max:128',
            'regex:/[a-z]/',
            'regex:/[A-Z]/',
            'regex:/[0-9]/',
            'regex:/[^a-zA-Z0-9\s]/',
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }

    /**
     * Validation error messages for the given password field name.
     */
    public static function messages(string $field = 'password'): array
    {
        return [
            "{$field}.required" => 'The password field is required.',
            "{$field}.string" => 'The password must be a string.',
            "{$field}.confirmed" => 'The passwords do not match.',
            "{$field}.min" => 'The password must be at least 8 characters.',
            "{$field}.max" => 'The password must not exceed 128 characters.',
            "{$field}.regex" => 'The password must include uppercase, lowercase, numeric, and special characters.',
        ];
    }

    /**
     * Retrieve policy thresholds from login_counts with safe defaults.
     */
    public static function settings(): array
    {
        $row = LoginCount::orderBy('id', 'DESC')->first();

        return [
            'password_age' => (int) ($row && $row->password_age ? $row->password_age : self::DEFAULT_PASSWORD_AGE_DAYS),
            'history_count' => (int) ($row && $row->login_history_count ? $row->login_history_count : self::DEFAULT_HISTORY_COUNT),
            'max_attempts' => (int) ($row && $row->login_count ? $row->login_count : self::DEFAULT_MAX_FAILED_ATTEMPTS),
        ];
    }

    /**
     * Check whether the plain-text password matches the current password
     * or any of the last N passwords in history.
     */
    public static function isReused(User $user, string $plainPassword): bool
    {
        if (Hash::check($plainPassword, $user->password)) {
            return true;
        }

        $settings = self::settings();
        $pastPasswords = $user->passwordHistories()
            ->latest()
            ->take($settings['history_count'])
            ->pluck('password');

        foreach ($pastPasswords as $pastPassword) {
            if (Hash::check($plainPassword, $pastPassword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Record the user's current hashed password in password history.
     */
    public static function recordHistory(User $user): void
    {
        $user->passwordHistories()->create([
            'password' => $user->password,
        ]);
    }
}
