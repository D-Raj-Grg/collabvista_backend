<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UsernameFormat implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Length: 3-30 characters
        if (strlen($value) < 3 || strlen($value) > 30) {
            $fail('Username must be between 3 and 30 characters.');

            return;
        }

        // Format: alphanumeric + underscores only, must start with letter/number
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_]*$/', $value)) {
            $fail('Username can only contain letters, numbers, and underscores, and must start with a letter or number.');

            return;
        }

        // No consecutive underscores
        if (str_contains($value, '__')) {
            $fail('Username cannot contain consecutive underscores.');

            return;
        }

        // No ending with underscore
        if (str_ends_with($value, '_')) {
            $fail('Username cannot end with an underscore.');

            return;
        }

        // Check against reserved usernames
        $reserved = config('username.reserved', [
            'admin', 'api', 'www', 'mail', 'smtp', 'support', 'help',
            'collabvista', 'official', 'verified', 'system', 'root',
            'administrator', 'moderator', 'staff', 'team', 'info',
            'contact', 'sales', 'billing', 'noreply', 'abuse',
        ]);

        if (in_array(strtolower($value), $reserved)) {
            $fail('This username is reserved and cannot be used.');

            return;
        }
    }
}
