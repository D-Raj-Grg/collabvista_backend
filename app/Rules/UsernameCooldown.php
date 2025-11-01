<?php

namespace App\Rules;

use App\Services\UsernameService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UsernameCooldown implements ValidationRule
{
    public function __construct(private $user)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $usernameService = app(UsernameService::class);

        if (!$usernameService->canChangeUsername($this->user)) {
            $nextDate = $usernameService->getNextChangeAvailableAt($this->user);
            $fail("You can change your username again on {$nextDate->format('F j, Y')}");
        }
    }
}
