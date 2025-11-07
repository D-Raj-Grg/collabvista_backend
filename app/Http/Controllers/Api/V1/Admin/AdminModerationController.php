<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Campaign;
use App\Models\Collaboration;
use App\Models\ContentReport;
use App\Models\Message;
use App\Models\Service;
use App\Models\User;
use App\Models\UserWarning;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * @group Admin - Content Moderation
 *
 * Admin APIs for content moderation and user warnings.
 */
class AdminModerationController extends BaseApiController
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * List all content reports.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ContentReport::with(['reporter', 'reviewer']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', strtoupper($request->status));
        }

        // Filter by target type
        if ($request->has('target_type')) {
            $query->where('target_type', strtoupper($request->target_type));
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = $request->input('per_page', 20);
        $reports = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($reports);
    }

    /**
     * Get report details with target content.
     */
    public function show(string $uuid): JsonResponse
    {
        $report = ContentReport::where('uuid', $uuid)
            ->with(['reporter', 'reviewer'])
            ->firstOrFail();

        // Load the target content based on type
        $targetContent = null;
        switch ($report->target_type) {
            case 'USER':
                $targetContent = User::find($report->target_id);
                break;
            case 'SERVICE':
                $targetContent = Service::find($report->target_id);
                break;
            case 'CAMPAIGN':
                $targetContent = Campaign::find($report->target_id);
                break;
            case 'COLLABORATION':
                $targetContent = Collaboration::find($report->target_id);
                break;
            case 'MESSAGE':
                $targetContent = Message::find($report->target_id);
                break;
        }

        return $this->successResponse([
            'report'         => $report,
            'target_content' => $targetContent,
        ]);
    }

    /**
     * Review a content report.
     */
    public function review(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action'       => 'required|in:REMOVE_CONTENT,ISSUE_WARNING,DISMISS',
            'review_notes' => 'required|string|min:10',
            'severity'     => 'required_if:action,ISSUE_WARNING|in:LOW,MEDIUM,HIGH',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $report = ContentReport::where('uuid', $uuid)->firstOrFail();

        if ($report->isReviewed()) {
            return $this->errorResponse('Report has already been reviewed', 400);
        }

        return DB::transaction(function () use ($report, $request) {
            $action = $request->action;
            $actionTaken = null;

            // Execute action based on admin decision
            switch ($action) {
                case 'REMOVE_CONTENT':
                    $this->removeContent($report);
                    $actionTaken = 'REMOVED';
                    $report->update([
                        'status'       => 'ACTIONED',
                        'action_taken' => $actionTaken,
                        'reviewed_by'  => $request->user()->id,
                        'review_notes' => $request->review_notes,
                    ]);
                    break;

                case 'ISSUE_WARNING':
                    $targetUser = $this->getTargetUser($report);
                    if ($targetUser) {
                        UserWarning::create([
                            'user_id'   => $targetUser->id,
                            'issued_by' => $request->user()->id,
                            'reason'    => $request->review_notes,
                            'severity'  => $request->severity,
                        ]);
                        $actionTaken = 'WARNING_ISSUED';

                        // Send notification to user
                        $this->notificationService->notifyUserWarning(
                            $targetUser,
                            [
                                'severity' => $request->severity,
                                'reason'   => $request->review_notes,
                            ]
                        );
                    }
                    $report->update([
                        'status'       => 'ACTIONED',
                        'action_taken' => $actionTaken,
                        'reviewed_by'  => $request->user()->id,
                        'review_notes' => $request->review_notes,
                    ]);
                    break;

                case 'DISMISS':
                    $actionTaken = 'DISMISSED';
                    $report->update([
                        'status'       => 'DISMISSED',
                        'action_taken' => $actionTaken,
                        'reviewed_by'  => $request->user()->id,
                        'review_notes' => $request->review_notes,
                    ]);
                    break;
            }

            // Notify reporter
            $this->notificationService->notifyReportReviewed(
                $report->reporter,
                [
                    'report_uuid'  => $report->uuid,
                    'action_taken' => $actionTaken,
                    'notes'        => $request->review_notes,
                ]
            );

            return $this->successResponse($report, 'Report reviewed successfully');
        });
    }

    /**
     * Issue warning to a user.
     */
    public function warnUser(string $uuid, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'severity' => 'required|in:LOW,MEDIUM,HIGH',
            'reason'   => 'required|string|min:20',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $user = User::where('uuid', $uuid)->firstOrFail();

        return DB::transaction(function () use ($user, $request) {
            // Create warning
            $warning = UserWarning::create([
                'user_id'   => $user->id,
                'issued_by' => $request->user()->id,
                'reason'    => $request->reason,
                'severity'  => $request->severity,
            ]);

            // Send notification
            $this->notificationService->notifyUserWarning(
                $user,
                [
                    'severity' => $request->severity,
                    'reason'   => $request->reason,
                ]
            );

            // Check for auto-suspension (3+ HIGH severity warnings)
            if ($request->severity === 'HIGH') {
                $highWarningCount = UserWarning::where('user_id', $user->id)
                    ->where('severity', 'HIGH')
                    ->count();

                if ($highWarningCount >= 3 && !$user->is_suspended) {
                    $user->update(['is_suspended' => true]);
                    $this->notificationService->notifyUserSuspended(
                        $user,
                        ['reason' => 'Multiple high-severity warnings']
                    );
                }
            }

            return $this->successResponse($warning, 'Warning issued successfully');
        });
    }

    /**
     * Get user warning history.
     */
    public function userWarnings(string $uuid, Request $request): JsonResponse
    {
        $user = User::where('uuid', $uuid)->firstOrFail();

        $warnings = UserWarning::where('user_id', $user->id)
            ->with(['issuer'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 20));

        return $this->successResponse($warnings);
    }

    /**
     * Get moderation analytics.
     */
    public function analytics(Request $request): JsonResponse
    {
        $totalReports = ContentReport::count();
        $pendingCount = ContentReport::where('status', 'PENDING')->count();
        $removedCount = ContentReport::where('action_taken', 'REMOVED')->count();
        $warningsIssued = UserWarning::count();
        $dismissedCount = ContentReport::where('status', 'DISMISSED')->count();

        return $this->successResponse([
            'total_reports'   => $totalReports,
            'pending_count'   => $pendingCount,
            'removed_count'   => $removedCount,
            'warnings_issued' => $warningsIssued,
            'dismissed_count' => $dismissedCount,
        ]);
    }

    /**
     * Remove content based on report type.
     */
    private function removeContent(ContentReport $report): void
    {
        switch ($report->target_type) {
            case 'USER':
                // Soft delete or suspend user
                $user = User::find($report->target_id);
                if ($user) {
                    $user->update(['is_suspended' => true]);
                }
                break;

            case 'SERVICE':
                $service = Service::find($report->target_id);
                if ($service) {
                    $service->delete(); // Soft delete
                }
                break;

            case 'CAMPAIGN':
                $campaign = Campaign::find($report->target_id);
                if ($campaign) {
                    $campaign->delete(); // Soft delete
                }
                break;

            case 'COLLABORATION':
                $collaboration = Collaboration::find($report->target_id);
                if ($collaboration) {
                    $collaboration->delete(); // Soft delete
                }
                break;

            case 'MESSAGE':
                $message = Message::find($report->target_id);
                if ($message) {
                    $message->delete(); // Soft delete
                }
                break;
        }
    }

    /**
     * Get the target user from the report.
     */
    private function getTargetUser(ContentReport $report): ?User
    {
        switch ($report->target_type) {
            case 'USER':
                return User::find($report->target_id);

            case 'SERVICE':
                $service = Service::with('creatorProfile.user')->find($report->target_id);

                return $service?->creatorProfile?->user;

            case 'CAMPAIGN':
                $campaign = Campaign::with('brandProfile.user')->find($report->target_id);

                return $campaign?->brandProfile?->user;

            case 'COLLABORATION':
                $collaboration = Collaboration::with('creator')->find($report->target_id);

                return $collaboration?->creator;

            case 'MESSAGE':
                $message = Message::with('sender')->find($report->target_id);

                return $message?->sender;

            default:
                return null;
        }
    }
}
