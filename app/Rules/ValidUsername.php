<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates username according to CollabVista requirements:
 * - 3-30 characters
 * - Alphanumeric and underscores only
 * - Case-insensitive uniqueness
 * - Not in reserved list
 * - No @ symbol (stored without it)
 */
class ValidUsername implements ValidationRule
{
    /**
     * List of reserved usernames that cannot be used.
     */
    private const RESERVED_USERNAMES = [
        'admin',
        'administrator',
        'system',
        'api',
        'root',
        'support',
        'help',
        'info',
        'contact',
        'collabvista',
        'about',
        'terms',
        'privacy',
        'settings',
        'account',
        'profile',
        'dashboard',
        'login',
        'logout',
        'register',
        'signup',
        'signin',
        'signout',
        'auth',
        'oauth',
        'user',
        'users',
        'creator',
        'creators',
        'brand',
        'brands',
        'service',
        'services',
        'campaign',
        'campaigns',
        'collaboration',
        'collaborations',
        'message',
        'messages',
        'notification',
        'notifications',
        'payment',
        'payments',
        'payout',
        'payouts',
        'wallet',
        'organization',
        'organizations',
        'workspace',
        'workspaces',
        'www',
        'mail',
        'email',
        'blog',
        'forum',
        'shop',
        'store',
        'official',
        'staff',
        'moderator',
        'webmaster',
        'postmaster',
        'hostmaster',
        'abuse',
        'security',
        'noreply',
        'no-reply',
        'donotreply',
    ];

    private ?int $userId;

    /**
     * Create a new rule instance.
     *
     * @param int|null $userId The user ID to exclude from uniqueness check (for updates)
     */
    public function __construct(?int $userId = null)
    {
        $this->userId = $userId;
    }

    /**
     * Run the validation rule.
     *
     * @param \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Ensure value is a string
        if (!is_string($value)) {
            $fail('The :attribute must be a string.');

            return;
        }

        // Remove @ symbol if present (we don't store it)
        $username = ltrim($value, '@');

        // Convert to lowercase for validation
        $username = strtolower($username);

        // Check length (3-30 characters)
        if (strlen($username) < 3) {
            $fail('The :attribute must be at least 3 characters.');

            return;
        }

        if (strlen($username) > 30) {
            $fail('The :attribute must not exceed 30 characters.');

            return;
        }

        // Check format: alphanumeric and underscores only
        if (!preg_match('/^[a-z0-9_]+$/', $username)) {
            $fail('The :attribute may only contain letters, numbers, and underscores.');

            return;
        }

        // Check if starts or ends with underscore (optional stricter rule)
        if (str_starts_with($username, '_') || str_ends_with($username, '_')) {
            $fail('The :attribute cannot start or end with an underscore.');

            return;
        }

        // Check if contains consecutive underscores
        if (str_contains($username, '__')) {
            $fail('The :attribute cannot contain consecutive underscores.');

            return;
        }

        // Check against reserved list
        if (in_array($username, self::RESERVED_USERNAMES, true)) {
            $fail('The :attribute is reserved and cannot be used.');

            return;
        }

        // Check uniqueness (case-insensitive)
        $query = User::whereRaw('LOWER(username) = ?', [$username]);

        // Exclude current user if updating
        if ($this->userId !== null) {
            $query->where('id', '!=', $this->userId);
        }

        if ($query->exists()) {
            $fail('The :attribute is already taken.');

            return;
        }
    }
}
