<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserPreferencesController extends BaseApiController
{
    /**
     * Get user notification preferences.
     */
    public function getNotificationPreferences(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $metadata = $user->metadata ?? [];
            $preferences = $metadata['notification_preferences'] ?? $this->getDefaultPreferences();

            return $this->successResponse($preferences, 'Notification preferences retrieved successfully');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve notification preferences');
        }
    }

    /**
     * Update user notification preferences.
     */
    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        try {
            /** @var \App\Models\User $user */
            $user = $request->user();

            $validator = Validator::make($request->all(), [
                'email_notifications'    => 'required|boolean',
                'email_collaborations'   => 'required|boolean',
                'email_messages'         => 'required|boolean',
                'email_campaigns'        => 'required|boolean',
                'email_services'         => 'required|boolean',
                'email_marketing'        => 'required|boolean',
                'browser_notifications'  => 'required|boolean',
                'browser_collaborations' => 'required|boolean',
                'browser_messages'       => 'required|boolean',
                'browser_campaigns'      => 'required|boolean',
            ]);

            if ($validator->fails()) {
                return $this->validationErrorResponse($validator->errors()->first());
            }

            $preferences = $request->only([
                'email_notifications',
                'email_collaborations',
                'email_messages',
                'email_campaigns',
                'email_services',
                'email_marketing',
                'browser_notifications',
                'browser_collaborations',
                'browser_messages',
                'browser_campaigns',
            ]);

            // Get existing metadata or initialize empty array
            $metadata = $user->metadata ?? [];

            // Update notification preferences
            $metadata['notification_preferences'] = $preferences;

            // Save to database
            $user->metadata = $metadata;
            $user->save();

            return $this->successResponse($preferences, 'Notification preferences updated successfully');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to update notification preferences');
        }
    }

    /**
     * Get default notification preferences.
     *
     * @return array<string, bool>
     */
    private function getDefaultPreferences(): array
    {
        return [
            'email_notifications'    => true,
            'email_collaborations'   => true,
            'email_messages'         => true,
            'email_campaigns'        => true,
            'email_services'         => true,
            'email_marketing'        => false,
            'browser_notifications'  => true,
            'browser_collaborations' => true,
            'browser_messages'       => true,
            'browser_campaigns'      => true,
        ];
    }
}
