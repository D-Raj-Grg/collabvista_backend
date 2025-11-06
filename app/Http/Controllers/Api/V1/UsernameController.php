<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Rules\UsernameCooldown;
use App\Rules\UsernameFormat;
use App\Services\UsernameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UsernameController extends Controller
{
    public function __construct(private UsernameService $usernameService)
    {
    }

    /**
     * Check username availability.
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkAvailability(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', new UsernameFormat()],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'available'   => false,
                'username'    => $request->username,
                'error'       => $validator->errors()->first('username'),
                'suggestions' => [],
            ], 422);
        }

        $username = $this->usernameService->normalizeInput($request->username);
        $available = $this->usernameService->isAvailable($username);

        $response = [
            'available' => $available,
            'username'  => $username,
        ];

        if (!$available) {
            $response['suggestions'] = $this->usernameService->generateSuggestions($username);
        } else {
            $response['suggestions'] = [];
        }

        return response()->json($response);
    }

    /**
     * Update username.
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'username' => [
                'required',
                'string',
                new UsernameFormat(),
                new UsernameCooldown($user),
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();

            // Add suggestions if username is taken
            if ($errors->has('username') && str_contains($errors->first('username'), 'taken')) {
                return response()->json([
                    'success'     => false,
                    'message'     => $errors->first('username'),
                    'errors'      => $errors->toArray(),
                    'suggestions' => $this->usernameService->generateSuggestions($request->username),
                ], 422);
            }

            return response()->json([
                'success' => false,
                'message' => $errors->first('username'),
                'errors'  => $errors->toArray(),
            ], 422);
        }

        $newUsername = $this->usernameService->normalizeInput($request->username);

        // Check if username actually changed
        if ($user->username === $newUsername) {
            return response()->json([
                'success' => false,
                'message' => 'This is already your current username.',
            ], 422);
        }

        // Update username
        $this->usernameService->updateUsername(
            $user,
            $newUsername,
            'user',
            $request->ip()
        );

        // Refresh user model
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Username updated successfully',
            'data'    => [
                'username'                 => $user->username,
                'username_changed_at'      => $user->username_last_changed_at,
                'next_change_available_at' => $user->getNextUsernameChangeDate(),
            ],
        ]);
    }

    /**
     * Get username change info.
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getChangeInfo(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'can_change'               => $user->canChangeUsername(),
            'current_username'         => $user->username,
            'last_changed_at'          => $user->username_last_changed_at,
            'next_change_available_at' => $user->getNextUsernameChangeDate(),
            'days_remaining'           => $user->username_last_changed_at
                ? max(0, $user->getNextUsernameChangeDate()->diffInDays(now()))
                : 0,
        ]);
    }

    /**
     * Get username change history.
     *
     * @param Request $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHistory(Request $request)
    {
        $user = $request->user();

        $history = $user->usernameHistory()
            ->select(['old_username', 'new_username', 'changed_by', 'changed_at'])
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $history,
        ]);
    }
}
