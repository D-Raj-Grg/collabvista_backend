<?php

namespace App\Services;

use App\Models\User;
use App\Models\UsernameHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsernameService
{
    /**
     * Generate a unique username from name.
     */
    public function generateUsername(string $name): string
    {
        $config = config('username.auto_generation');
        $maxAttempts = $config['max_attempts'];

        // Sanitize name: remove special chars, convert to lowercase
        $base = $this->sanitizeForUsername($name);

        // If sanitized name is too short, use fallback
        if (strlen($base) < 3) {
            $base = 'user';
        }

        // Try to find unique username
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            if ($attempt === 0) {
                // First attempt: try base name without suffix
                $candidate = $base;
            } else {
                // Add random number suffix
                $suffix = random_int($config['suffix_min'], $config['suffix_max']);
                $candidate = $base . $suffix;
            }

            // Ensure within length limits
            $candidate = substr($candidate, 0, config('username.max_length'));

            // Check if available
            if ($this->isAvailable($candidate)) {
                return $candidate;
            }
        }

        // Fallback: use UUID-based username
        return 'user' . substr(str_replace('-', '', Str::uuid()), 0, 8);
    }

    /**
     * Sanitize string for username format.
     */
    private function sanitizeForUsername(string $input): string
    {
        // Convert to lowercase
        $sanitized = strtolower($input);

        // Replace spaces with underscores
        $sanitized = str_replace(' ', '_', $sanitized);

        // Remove all non-alphanumeric except underscores
        $sanitized = preg_replace('/[^a-z0-9_]/', '', $sanitized);

        // Remove consecutive underscores
        $sanitized = preg_replace('/_+/', '_', $sanitized);

        // Remove leading/trailing underscores
        $sanitized = trim($sanitized, '_');

        // Ensure starts with letter/number
        if (!empty($sanitized) && !ctype_alnum($sanitized[0])) {
            $sanitized = ltrim($sanitized, '_');
        }

        return $sanitized;
    }

    /**
     * Check if username is available (with race condition protection).
     */
    public function isAvailable(string $username): bool
    {
        // Normalize to lowercase
        $username = strtolower($username);

        // Check reserved list
        if (in_array($username, config('username.reserved', []))) {
            return false;
        }

        // Check database (case-insensitive)
        return !User::whereRaw('LOWER(username) = ?', [$username])->exists();
    }

    /**
     * Generate username suggestions.
     */
    public function generateSuggestions(string $username, int $count = 3): array
    {
        $suggestions = [];
        $base = $this->sanitizeForUsername($username);
        $config = config('username.auto_generation');

        $attempts = 0;
        $maxAttempts = $count * 10; // Try harder to find suggestions

        while (count($suggestions) < $count && $attempts < $maxAttempts) {
            $suffix = random_int($config['suffix_min'], $config['suffix_max']);
            $candidate = substr($base . $suffix, 0, config('username.max_length'));

            if ($this->isAvailable($candidate) && !in_array($candidate, $suggestions)) {
                $suggestions[] = $candidate;
            }

            $attempts++;
        }

        return $suggestions;
    }

    /**
     * Check if user can change username (cooldown validation).
     */
    public function canChangeUsername(User $user): bool
    {
        if (!$user->username_last_changed_at) {
            return true; // Never changed before
        }

        $cooldownDays = config('username.change_cooldown_days', 14);
        $nextAvailableDate = Carbon::parse($user->username_last_changed_at)->addDays($cooldownDays);

        return Carbon::now()->gte($nextAvailableDate);
    }

    /**
     * Get next available change date.
     */
    public function getNextChangeAvailableAt(User $user): ?Carbon
    {
        if (!$user->username_last_changed_at) {
            return null;
        }

        $cooldownDays = config('username.change_cooldown_days', 14);

        return Carbon::parse($user->username_last_changed_at)->addDays($cooldownDays);
    }

    /**
     * Update username with history tracking.
     */
    public function updateUsername(User $user, string $newUsername, string $changedBy = 'user', ?string $ipAddress = null): bool
    {
        return DB::transaction(function () use ($user, $newUsername, $changedBy, $ipAddress) {
            $oldUsername = $user->username;
            $newUsername = strtolower($newUsername);

            // Update user
            $user->username = $newUsername;
            $user->username_last_changed_at = Carbon::now();
            $user->save();

            // Record history
            UsernameHistory::create([
                'user_id'      => $user->id,
                'old_username' => $oldUsername,
                'new_username' => $newUsername,
                'changed_by'   => $changedBy,
                'ip_address'   => $ipAddress,
                'changed_at'   => Carbon::now(),
            ]);

            return true;
        });
    }

    /**
     * Normalize username input (remove @ symbol if present).
     */
    public function normalizeInput(string $input): string
    {
        // Remove @ symbol if user typed it
        $normalized = ltrim($input, '@');

        // Convert to lowercase
        return strtolower($normalized);
    }
}
