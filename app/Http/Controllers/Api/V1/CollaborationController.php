<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\CollabVista\Collaboration\CounterOfferRequest;
use App\Http\Requests\CollabVista\Collaboration\RateCollaborationRequest;
use App\Http\Requests\CollabVista\Collaboration\StoreCollaborationRequest;
use App\Http\Requests\CollabVista\Collaboration\UploadDeliverableRequest;
use App\Mail\CollaborationAcceptedByCreator;
use App\Mail\CollaborationCompletedNotification;
use App\Mail\CollaborationRequestReceived;
use App\Mail\DeliverableApprovedNotification;
use App\Mail\DeliverableSubmittedNotification;
use App\Models\Collaboration;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use App\Services\BillingService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

/**
 * @group Collaborations
 *
 * APIs for managing collaborations between creators and brands. Includes creating requests,
 * accepting/declining, uploading deliverables, approvals, revisions, and ratings.
 */
class CollaborationController extends BaseApiController
{
    protected NotificationService $notificationService;

    protected RatingService $ratingService;

    public function __construct(
        NotificationService $notificationService,
        RatingService $ratingService
    ) {
        $this->notificationService = $notificationService;
        $this->ratingService = $ratingService;
    }

    /**
     * List own collaborations.
     *
     * Get all collaborations for the authenticated user (creator or brand).
     * Results are filtered based on user type and can be further filtered by status.
     *
     * @queryParam status string optional Filter by status: PENDING, ACCEPTED, IN_PROGRESS, DELIVERED, COMPLETED, CANCELLED, DISPUTED. Example: PENDING
     * @queryParam payment_status string optional Filter by payment status: PENDING, ESCROWED, RELEASED, REFUNDED. Example: ESCROWED
     *
     * @response 200 {
     *   "success": true,
     *   "data": [{
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "brief": "Create 3 TikTok videos showcasing our product",
     *     "agreed_price": "50000.00",
     *     "deadline": "2025-11-01",
     *     "status": "IN_PROGRESS",
     *     "payment_status": "ESCROWED",
     *     "creator": {"name": "John Doe", "email": "john@example.com"},
     *     "brand": {"name": "ACME Corp"},
     *     "created_at": "2025-10-19T10:30:00.000000Z"
     *   }]
     * }
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $query = Collaboration::query();

            // Filter by user type
            if ($user->user_type === 'CREATOR') {
                $query->where('creator_id', $user->id);
            } elseif ($user->user_type === 'BRAND') {
                // Get all organizations the user belongs to
                $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');

                // If no organizations, return empty result instead of error
                if ($organizationIds->isEmpty()) {
                    return $this->successResponse([
                        'data'         => [],
                        'current_page' => 1,
                        'last_page'    => 1,
                        'per_page'     => 20,
                        'total'        => 0,
                        'from'         => null,
                        'to'           => null,
                    ]);
                }

                $query->whereIn('brand_id', $organizationIds);
            }

            // Apply status filter
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            // Apply payment status filter
            if ($request->filled('payment_status')) {
                $query->where('payment_status', $request->payment_status);
            }

            $collaborations = $query->with(['creator', 'brand', 'campaign', 'service', 'payment'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);

            return $this->successResponse($collaborations);
        } catch (\Exception $e) {
            \Log::error('Failed to load collaborations: ' . $e->getMessage(), [
                'user_id'   => $request->user()->id,
                'user_type' => $request->user()->user_type,
                'trace'     => $e->getTraceAsString(),
            ]);

            return $this->errorResponse('Failed to load collaborations: ' . $e->getMessage());
        }
    }

    /**
     * Create collaboration request.
     *
     * Brand sends a collaboration request to a creator. Can optionally attach to an existing campaign.
     *
     * @bodyParam creator_uuid string required Creator's UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam campaign_uuid string optional Campaign UUID to attach to. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam service_uuid string optional Service UUID from creator's services. Example: 550e8400-e29b-41d4-a716-446655440000
     * @bodyParam brief string required Collaboration brief/description. Example: Create 3 TikTok videos showcasing our sustainable fashion line
     * @bodyParam agreed_price number required Agreed price in NPR. Example: 50000.00
     * @bodyParam deadline date required Deadline date (YYYY-MM-DD). Example: 2025-11-01
     * @bodyParam allowed_revisions integer optional Number of allowed revisions (default: 2). Example: 2
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Collaboration request sent successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "PENDING",
     *     "brief": "Create 3 TikTok videos",
     *     "agreed_price": "50000.00"
     *   }
     * }
     */
    public function store(StoreCollaborationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return DB::transaction(function () use ($request, $validated) {
            $user = $request->user();

            // Get current organization (brand)
            $organization = $this->getCurrentOrganization();
            if (!$organization) {
                return $this->errorResponse('Please select an organization first');
            }

            // Get creator
            $creator = User::where('uuid', $validated['creator_uuid'])->firstOrFail();
            if ($creator->user_type !== 'CREATOR') {
                return $this->errorResponse('Selected user is not a creator');
            }

            // Get campaign if provided
            $campaignId = null;
            if (isset($validated['campaign_uuid'])) {
                $campaign = \App\Models\Campaign::where('uuid', $validated['campaign_uuid'])
                    ->where('brand_id', $organization->id)
                    ->firstOrFail();
                $campaignId = $campaign->id;
            }

            // Get service if provided
            $serviceId = null;
            if (isset($validated['service_uuid'])) {
                $service = \App\Models\Service::where('uuid', $validated['service_uuid'])
                    ->where('creator_id', $creator->id)
                    ->firstOrFail();
                $serviceId = $service->id;
            }

            // Create collaboration
            $collaboration = Collaboration::create([
                'campaign_id'       => $campaignId,
                'creator_id'        => $creator->id,
                'brand_id'          => $organization->id,
                'service_id'        => $serviceId,
                'brief'             => $validated['brief'],
                'deliverables'      => $validated['deliverables'] ?? null,
                'agreed_price'      => $validated['agreed_price'],
                'deadline'          => $validated['deadline'],
                'allowed_revisions' => $validated['allowed_revisions'] ?? 2,
                'revision_count'    => 0,
                'status'            => 'PENDING',
                'payment_status'    => 'PENDING',
            ]);

            // Send notification to creator
            $this->notificationService->notifyCollaborationRequest($creator, [
                'uuid'         => $collaboration->uuid,
                'brand_name'   => $organization->name,
                'brief'        => $validated['brief'],
                'agreed_price' => $validated['agreed_price'],
                'deadline'     => $validated['deadline'],
            ]);

            // Send email notification to creator (new request)
            Mail::to($creator->email)->queue(new CollaborationRequestReceived($collaboration));

            // Send confirmation notification to brand users
            $brandUsers = $organization->users()->get();
            foreach ($brandUsers as $brandUser) {
                $this->notificationService->notifyCollaborationRequest($brandUser, [
                    'uuid'            => $collaboration->uuid,
                    'creator_name'    => $creator->name,
                    'brief'           => $validated['brief'],
                    'agreed_price'    => $validated['agreed_price'],
                    'deadline'        => $validated['deadline'],
                    'is_confirmation' => true,
                ]);
            }

            return $this->createdResponse($collaboration, 'Collaboration request sent successfully');
        });
    }

    /**
     * Get single collaboration.
     *
     * Retrieve details of a specific collaboration.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "brief": "Create 3 TikTok videos",
     *     "agreed_price": "50000.00",
     *     "deadline": "2025-11-01",
     *     "status": "IN_PROGRESS",
     *     "payment_status": "ESCROWED",
     *     "revision_count": 0,
     *     "allowed_revisions": 2,
     *     "deliverables": null,
     *     "creator": {"name": "John Doe"},
     *     "brand": {"name": "ACME Corp"},
     *     "campaign": {"title": "Fashion Week 2025"},
     *     "service": {"title": "TikTok Video Package"},
     *     "messages": []
     *   }
     * }
     */
    public function show(string $uuid): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Authorization check
        $user = request()->user();
        if ($user->user_type === 'CREATOR' && $collaboration->creator_id !== $user->id) {
            return $this->forbiddenResponse('You do not have access to this collaboration');
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if (!$organizationIds->contains($collaboration->brand_id)) {
                return $this->forbiddenResponse('You do not have access to this collaboration');
            }
        }

        $collaboration->load(['creator', 'brand', 'campaign', 'service', 'payment', 'messages']);

        return $this->successResponse($collaboration);
    }

    /**
     * Accept collaboration.
     *
     * Creator accepts the collaboration request.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Collaboration accepted successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "ACCEPTED"
     *   }
     * }
     */
    public function accept(string $uuid): JsonResponse
    {
        $user = request()->user();

        if ($user->user_type !== 'CREATOR') {
            return $this->forbiddenResponse('Only creators can accept collaborations');
        }

        $collaboration = Collaboration::where('uuid', $uuid)
            ->where('creator_id', $user->id)
            ->with(['brand', 'creator'])
            ->firstOrFail();

        if ($collaboration->status !== 'PENDING') {
            return $this->errorResponse('Only pending collaborations can be accepted');
        }

        $collaboration->update(['status' => 'ACCEPTED']);

        // Send notification to brand users
        $brandOrganization = $collaboration->brand;
        $brandUsers = $brandOrganization->users()->get();
        foreach ($brandUsers as $brandUser) {
            $this->notificationService->notifyCollaborationAccepted($brandUser, [
                'uuid'         => $collaboration->uuid,
                'creator_name' => $user->name,
                'brief'        => $collaboration->brief,
                'agreed_price' => $collaboration->agreed_price,
            ]);

            // Send email notification to brand (accepted)
            Mail::to($brandUser->email)->queue(new CollaborationAcceptedByCreator($collaboration));
        }

        // Send confirmation notification to creator
        $this->notificationService->notifyCollaborationAccepted($user, [
            'uuid'            => $collaboration->uuid,
            'brand_name'      => $brandOrganization->name,
            'brief'           => $collaboration->brief,
            'agreed_price'    => $collaboration->agreed_price,
            'is_confirmation' => true,
        ]);

        return $this->successResponse($collaboration, 'Collaboration accepted successfully');
    }

    /**
     * Decline collaboration.
     *
     * Creator declines the collaboration request.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam reason string optional Reason for declining. Example: I'm not available during this timeframe
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Collaboration declined successfully",
     *   "data": null
     * }
     */
    public function decline(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->user_type !== 'CREATOR') {
            return $this->forbiddenResponse('Only creators can decline collaborations');
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $collaboration = Collaboration::where('uuid', $uuid)
            ->where('creator_id', $user->id)
            ->with(['brand'])
            ->firstOrFail();

        if ($collaboration->status !== 'PENDING') {
            return $this->errorResponse('Only pending collaborations can be declined');
        }

        $collaboration->update([
            'status'      => 'CANCELLED',
            'admin_notes' => $validated['reason'] ?? null,
        ]);

        // Send notification to brand users
        $brandOrganization = $collaboration->brand;
        $brandUsers = $brandOrganization->users()->get();
        foreach ($brandUsers as $brandUser) {
            $this->notificationService->notifyCollaborationDeclined($brandUser, [
                'uuid'         => $collaboration->uuid,
                'creator_name' => $user->name,
                'reason'       => $validated['reason'] ?? 'No reason provided',
            ]);
        }

        // Send confirmation notification to creator
        $this->notificationService->notifyCollaborationDeclined($user, [
            'uuid'            => $collaboration->uuid,
            'brand_name'      => $brandOrganization->name,
            'reason'          => $validated['reason'] ?? 'No reason provided',
            'is_confirmation' => true,
        ]);

        return $this->successResponse(null, 'Collaboration declined successfully');
    }

    /**
     * Counter offer.
     *
     * Creator sends a counter offer with different terms.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam agreed_price number optional New price offer. Example: 75000.00
     * @bodyParam deadline date optional New deadline. Example: 2025-11-15
     * @bodyParam message string required Message explaining the counter offer. Example: I can do this for 75k with extended deadline
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Counter offer sent successfully. Waiting for brand approval.",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "agreed_price": "75000.00",
     *     "deadline": "2025-11-15"
     *   }
     * }
     */
    public function counterOffer(string $uuid, CounterOfferRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $collaboration = Collaboration::where('uuid', $uuid)
            ->where('creator_id', $user->id)
            ->with(['brand'])
            ->firstOrFail();

        if ($collaboration->status !== 'PENDING') {
            return $this->errorResponse('Only pending collaborations can receive counter offers');
        }

        $updateData = [];
        if (isset($validated['agreed_price'])) {
            $updateData['agreed_price'] = $validated['agreed_price'];
        }
        if (isset($validated['deadline'])) {
            $updateData['deadline'] = $validated['deadline'];
        }

        $collaboration->update($updateData);

        // Send notification to brand users
        $brandOrganization = $collaboration->brand;
        $brandUsers = $brandOrganization->users()->get();
        foreach ($brandUsers as $brandUser) {
            $this->notificationService->notifyCounterOffer($brandUser, [
                'uuid'         => $collaboration->uuid,
                'creator_name' => $user->name,
                'message'      => $validated['message'],
                'agreed_price' => $collaboration->agreed_price,
                'deadline'     => $collaboration->deadline,
            ]);
        }

        // Send confirmation notification to creator
        $this->notificationService->notifyCounterOffer($user, [
            'uuid'            => $collaboration->uuid,
            'brand_name'      => $brandOrganization->name,
            'message'         => $validated['message'],
            'agreed_price'    => $collaboration->agreed_price,
            'deadline'        => $collaboration->deadline,
            'is_confirmation' => true,
        ]);

        return $this->successResponse($collaboration, 'Counter offer sent successfully. Waiting for brand approval.');
    }

    /**
     * Cancel collaboration.
     *
     * Either party can cancel the collaboration (before payment is released).
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam reason string required Reason for cancellation. Example: Project scope changed
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Collaboration cancelled successfully",
     *   "data": null
     * }
     */
    public function cancel(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand'])
            ->firstOrFail();

        // Authorization check
        $authorized = false;
        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
            }
        }

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have permission to cancel this collaboration');
        }

        // Cannot cancel if payment is already released
        if ($collaboration->payment_status === 'RELEASED') {
            return $this->errorResponse('Cannot cancel collaboration after payment is released');
        }

        $collaboration->update([
            'status'      => 'CANCELLED',
            'admin_notes' => $validated['reason'],
        ]);

        // Send notification to both parties
        $cancelledBy = $user->name;

        // Notify creator
        $this->notificationService->notifyCollaborationCancelled($collaboration->creator, [
            'uuid'   => $collaboration->uuid,
            'reason' => "Cancelled by {$cancelledBy}: {$validated['reason']}",
        ]);

        // Notify brand users
        $brandUsers = $collaboration->brand->users()->get();
        foreach ($brandUsers as $brandUser) {
            $this->notificationService->notifyCollaborationCancelled($brandUser, [
                'uuid'   => $collaboration->uuid,
                'reason' => "Cancelled by {$cancelledBy}: {$validated['reason']}",
            ]);
        }

        return $this->successResponse(null, 'Collaboration cancelled successfully');
    }

    /**
     * Upload deliverable.
     *
     * Creator uploads deliverable files for the collaboration.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam file_paths array required Array of file paths (from upload API). Example: ["uploads/collaborations/123/deliverables/video1.mp4"]
     * @bodyParam message string optional Message with the deliverable. Example: Here's the final version
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Deliverable uploaded successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "DELIVERED",
     *     "deliverables": ["uploads/collaborations/123/deliverables/video1.mp4"]
     *   }
     * }
     */
    public function uploadDeliverable(string $uuid, UploadDeliverableRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $collaboration = Collaboration::where('uuid', $uuid)
            ->where('creator_id', $user->id)
            ->with(['brand'])
            ->firstOrFail();

        if (!in_array($collaboration->status, ['ACCEPTED', 'IN_PROGRESS'])) {
            return $this->errorResponse('Can only upload deliverables for accepted or in-progress collaborations');
        }

        // Append new deliverables to existing ones
        $existingDeliverables = $collaboration->deliverables ?? [];
        $newDeliverables = array_merge($existingDeliverables, $validated['file_paths']);

        $collaboration->update([
            'deliverables' => $newDeliverables,
            'status'       => 'DELIVERED',
        ]);

        // Send notification to brand users
        $brandUsers = $collaboration->brand->users()->get();
        foreach ($brandUsers as $brandUser) {
            $this->notificationService->notifyDeliverableUploaded($brandUser, [
                'uuid'         => $collaboration->uuid,
                'creator_name' => $user->name,
                'message'      => $validated['message'] ?? 'Deliverable uploaded',
            ]);

            // Send email notification to brand (deliverable submitted)
            Mail::to($brandUser->email)->queue(new DeliverableSubmittedNotification($collaboration));
        }

        // Send confirmation notification to creator
        $this->notificationService->notifyDeliverableUploaded($user, [
            'uuid'            => $collaboration->uuid,
            'brand_name'      => $collaboration->brand->name,
            'message'         => $validated['message'] ?? 'Deliverable uploaded successfully',
            'is_confirmation' => true,
        ]);

        return $this->successResponse($collaboration, 'Deliverable uploaded successfully');
    }

    /**
     * Approve deliverable.
     *
     * Brand approves the deliverable and releases payment.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam feedback string optional Feedback for the creator. Example: Great work!
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Deliverable approved. Payment will be released to creator.",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "COMPLETED"
     *   }
     * }
     */
    public function approveDeliverable(string $uuid, Request $request, PaymentService $paymentService, NotificationService $notificationService, RatingService $ratingService): JsonResponse
    {
        $user = $request->user();

        if ($user->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can approve deliverables');
        }

        $validated = $request->validate([
            'feedback' => 'nullable|string|max:1000',
        ]);

        return DB::transaction(function () use ($uuid, $user, $paymentService, $notificationService, $ratingService) {
            $collaboration = Collaboration::where('uuid', $uuid)
                ->with(['payment', 'creator'])
                ->lockForUpdate()
                ->firstOrFail();

            // Authorization check
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if (!$organizationIds->contains($collaboration->brand_id)) {
                return $this->forbiddenResponse('You do not have permission to approve this deliverable');
            }

            if ($collaboration->status !== 'DELIVERED') {
                return $this->errorResponse('Can only approve delivered collaborations');
            }

            $collaboration->update([
                'status' => 'COMPLETED',
            ]);

            // Update collaboration counts for both creator and brand profiles
            $ratingService->updateCreatorRating($collaboration->creator_id);
            $ratingService->updateBrandRating($collaboration->brand_id);

            // Send deliverable approved notification to creator
            $notificationService->notifyDeliverableApproved($collaboration->creator, [
                'uuid' => $collaboration->uuid,
            ]);

            // Send email notification to both parties (completed + rating request)
            Mail::to($collaboration->creator->email)->queue(new CollaborationCompletedNotification($collaboration, $collaboration->creator));

            // Send confirmation notification to brand users
            $brandUsers = $collaboration->brand->users()->get();
            foreach ($brandUsers as $brandUser) {
                $notificationService->notifyDeliverableApproved($brandUser, [
                    'uuid'            => $collaboration->uuid,
                    'is_confirmation' => true,
                ]);

                // Send email notification to brand (completed + rating request)
                Mail::to($brandUser->email)->queue(new CollaborationCompletedNotification($collaboration, $brandUser));
            }

            // Auto-release payment to creator's wallet
            if ($collaboration->payment && $collaboration->payment_status === 'ESCROWED') {
                // Process payment and credit wallet
                $result = $paymentService->processCollaborationPayment($collaboration, $collaboration->payment);

                // Update collaboration payment status
                $collaboration->update(['payment_status' => 'RELEASED']);

                // Send payment released notification to creator
                $notificationService->sendPaymentReleasedNotification(
                    $collaboration->creator,
                    $collaboration,
                    $result['net_amount']
                );

                // Send email notification to creator (approved + payment released)
                Mail::to($collaboration->creator->email)->queue(new DeliverableApprovedNotification($collaboration, $collaboration->payment));

                // Send payment released notification to brand users
                foreach ($brandUsers as $brandUser) {
                    $notificationService->sendPaymentReleasedNotification(
                        $brandUser,
                        $collaboration,
                        $result['net_amount']
                    );
                }
            }

            return $this->successResponse($collaboration, 'Deliverable approved. Payment has been released to creator\'s wallet.');
        });
    }

    /**
     * Request revision.
     *
     * Brand requests revisions to the deliverable.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam feedback string required Revision feedback. Example: Please adjust the color grading
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Revision requested successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "IN_PROGRESS",
     *     "revision_count": 1
     *   }
     * }
     */
    public function requestRevision(string $uuid, Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can request revisions');
        }

        $validated = $request->validate([
            'feedback' => 'required|string|max:1000',
        ]);

        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator'])
            ->firstOrFail();

        // Authorization check
        $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
        if (!$organizationIds->contains($collaboration->brand_id)) {
            return $this->forbiddenResponse('You do not have permission to request revisions');
        }

        if ($collaboration->status !== 'DELIVERED') {
            return $this->errorResponse('Can only request revisions for delivered collaborations');
        }

        if (!$collaboration->canRequestRevision()) {
            return $this->errorResponse('Maximum revisions limit reached');
        }

        $collaboration->update([
            'status'         => 'IN_PROGRESS',
            'revision_count' => $collaboration->revision_count + 1,
        ]);

        // Send notification to creator
        $this->notificationService->notifyRevisionRequested($collaboration->creator, [
            'collaboration_uuid' => $collaboration->uuid,
            'notes'              => $validated['feedback'],
            'revision_count'     => $collaboration->revision_count,
        ]);

        // Send confirmation notification to brand user
        $this->notificationService->notifyRevisionRequested($user, [
            'collaboration_uuid' => $collaboration->uuid,
            'notes'              => $validated['feedback'],
            'revision_count'     => $collaboration->revision_count,
            'is_confirmation'    => true,
        ]);

        return $this->successResponse($collaboration, 'Revision requested successfully');
    }

    /**
     * Rate collaboration.
     *
     * Submit rating and review after collaboration is completed.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam rating integer required Rating from 1 to 5. Example: 5
     * @bodyParam review string optional Review text. Example: Excellent work, very professional
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Rating submitted successfully",
     *   "data": {
     *     "uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "creator_rating": 5,
     *     "creator_review": "Excellent work"
     *   }
     * }
     */
    public function rate(string $uuid, RateCollaborationRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand'])
            ->firstOrFail();

        // Authorization check
        $authorized = false;
        $isCreator = false;
        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
            $isCreator = true;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
            }
        }

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have permission to rate this collaboration');
        }

        if (!$collaboration->canBeRated()) {
            return $this->errorResponse('Can only rate completed collaborations');
        }

        // Check if already rated
        if ($isCreator && $collaboration->brand_rating) {
            return $this->errorResponse('You have already rated this collaboration');
        } elseif (!$isCreator && $collaboration->creator_rating) {
            return $this->errorResponse('You have already rated this collaboration');
        }

        // Update rating based on user type
        if ($isCreator) {
            $collaboration->update([
                'brand_rating' => $validated['rating'],
                'brand_review' => $validated['review'] ?? null,
            ]);

            // Notify brand users
            $brandUsers = $collaboration->brand->users()->get();
            foreach ($brandUsers as $brandUser) {
                $this->notificationService->notifyRatingReceived($brandUser, [
                    'collaboration_uuid' => $collaboration->uuid,
                    'rating'             => $validated['rating'],
                    'comment'            => $validated['review'] ?? 'No comment',
                ]);
            }
        } else {
            $collaboration->update([
                'creator_rating' => $validated['rating'],
                'creator_review' => $validated['review'] ?? null,
            ]);

            // Notify creator
            $this->notificationService->notifyRatingReceived($collaboration->creator, [
                'collaboration_uuid' => $collaboration->uuid,
                'rating'             => $validated['rating'],
                'comment'            => $validated['review'] ?? 'No comment',
            ]);
        }

        // Update aggregated ratings on profiles
        if ($isCreator) {
            // Creator rated the brand - update brand profile rating
            $this->ratingService->updateBrandRating($collaboration->brand_id);
        } else {
            // Brand rated the creator - update creator profile rating
            $this->ratingService->updateCreatorRating($collaboration->creator_id);
        }

        return $this->successResponse($collaboration, 'Rating submitted successfully');
    }

    /**
     * Release payment to creator.
     *
     * Process payment release when deliverable is approved. This credits the creator's wallet
     * with the net amount after platform commission.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Payment released successfully",
     *   "data": {
     *     "collaboration_uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "total_amount": "50000.00",
     *     "commission": "7500.00",
     *     "net_amount": "42500.00",
     *     "payment_status": "RELEASED"
     *   }
     * }
     */
    public function releasePayment(string $uuid, PaymentService $paymentService): JsonResponse
    {
        $user = request()->user();

        if ($user->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can release payments');
        }

        return DB::transaction(function () use ($uuid, $user, $paymentService) {
            $collaboration = Collaboration::where('uuid', $uuid)
                ->with('payment')
                ->lockForUpdate()
                ->firstOrFail();

            // Authorization check
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if (!$organizationIds->contains($collaboration->brand_id)) {
                return $this->forbiddenResponse('You do not have permission to release payment for this collaboration');
            }

            // Validation
            if ($collaboration->payment_status === 'RELEASED') {
                return $this->errorResponse('Payment has already been released');
            }

            if ($collaboration->payment_status !== 'ESCROWED') {
                return $this->errorResponse('Payment must be in escrow before release');
            }

            if ($collaboration->status !== 'COMPLETED') {
                return $this->errorResponse('Collaboration must be completed before releasing payment');
            }

            if (!$collaboration->payment) {
                return $this->errorResponse('No payment found for this collaboration');
            }

            // Process payment release
            $result = $paymentService->processCollaborationPayment($collaboration, $collaboration->payment);

            // Update collaboration payment status
            $collaboration->update(['payment_status' => 'RELEASED']);

            return $this->successResponse([
                'collaboration_uuid' => $collaboration->uuid,
                'total_amount'       => $collaboration->agreed_price,
                'commission'         => $result['commission'],
                'net_amount'         => $result['net_amount'],
                'payment_status'     => 'RELEASED',
            ], 'Payment released successfully');
        });
    }

    /**
     * Get payment breakdown.
     *
     * Get breakdown of payment including commission for a collaboration.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "total_amount": "50000.00",
     *     "commission": "7500.00",
     *     "commission_rate": 0.15,
     *     "commission_percentage": 15,
     *     "net_amount": "42500.00"
     *   }
     * }
     */
    public function getPaymentBreakdown(string $uuid, PaymentService $paymentService): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Authorization check
        $user = request()->user();
        $authorized = false;
        if ($user->user_type === 'CREATOR' && $collaboration->creator_id === $user->id) {
            $authorized = true;
        } elseif ($user->user_type === 'BRAND') {
            $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
            if ($organizationIds->contains($collaboration->brand_id)) {
                $authorized = true;
            }
        }

        if (!$authorized) {
            return $this->forbiddenResponse('You do not have permission to view this payment breakdown');
        }

        $breakdown = $paymentService->getPaymentBreakdown((float) $collaboration->agreed_price);

        return $this->successResponse($breakdown);
    }

    /**
     * Initiate escrow payment for collaboration.
     *
     * Brand initiates payment which will be held in escrow until deliverables are approved.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @bodyParam gateway string required Payment gateway (esewa, khalti). Example: esewa
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "payment_uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "payment_url": "https://esewa.com.np/epay/main",
     *     "gateway": "esewa",
     *     "amount": "50000.00",
     *     "form_params": {
     *       "amount": "50000",
     *       "tax_amount": "0",
     *       "total_amount": "50000",
     *       "transaction_uuid": "550e8400-e29b-41d4-a716-446655440000",
     *       "product_code": "EPAYTEST",
     *       "product_service_charge": "0",
     *       "product_delivery_charge": "0",
     *       "success_url": "http://localhost:3000/payment/success",
     *       "failure_url": "http://localhost:3000/payment/failure",
     *       "signed_field_names": "total_amount,transaction_uuid,product_code",
     *       "signature": "xyz..."
     *     }
     *   }
     * }
     * @response 400 {
     *   "success": false,
     *   "message": "Payment already initiated for this collaboration"
     * }
     */
    public function initiatePayment(string $uuid, Request $request, BillingService $billingService, PaymentService $paymentService): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'gateway' => 'required|string|in:esewa,khalti,mock',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Only brand can initiate payment
        $user = $request->user();
        if ($user->user_type !== 'BRAND') {
            return $this->forbiddenResponse('Only brands can initiate payments');
        }

        $organizationIds = $user->accessibleOrganizations()->pluck('organizations.id');
        if (!$organizationIds->contains($collaboration->brand_id)) {
            return $this->forbiddenResponse('You do not have permission to pay for this collaboration');
        }

        // Check collaboration status
        if ($collaboration->status !== 'ACCEPTED') {
            return $this->errorResponse('Collaboration must be in ACCEPTED status to initiate payment', 400);
        }

        // Check if payment already exists
        if ($collaboration->payment_status !== 'PENDING') {
            return $this->errorResponse('Payment already initiated for this collaboration', 400);
        }

        return DB::transaction(function () use ($collaboration, $request, $paymentService, $billingService) {
            // Create payment record
            $payment = Payment::create([
                'user_id'          => $request->user()->id,
                'organization_id'  => $collaboration->brand_id,
                'amount'           => $collaboration->agreed_price,
                'currency'         => 'NPR',
                'gateway'          => $request->gateway,
                'status'           => 'pending',
                'payment_type'     => 'ESCROW',
                'collaboration_id' => $collaboration->id,
                'metadata'         => [
                    'collaboration_uuid' => $collaboration->uuid,
                    'creator_id'         => $collaboration->creator_id,
                ],
            ]);

            // Calculate payment breakdown
            $breakdown = $paymentService->getPaymentBreakdown((float) $collaboration->agreed_price);

            // Update payment with commission details
            $payment->update([
                'commission_rate'   => $breakdown['commission_rate'],
                'commission_amount' => $breakdown['commission'],
                'net_amount'        => $breakdown['net_amount'],
            ]);

            // Update collaboration with payment_id
            $collaboration->update([
                'payment_id' => $payment->id,
            ]);

            // Get gateway service and initiate payment
            $gatewayService = $billingService->getGateway($request->gateway);

            $gatewayResult = $gatewayService->initiatePayment([
                'amount'         => $collaboration->agreed_price,
                'order_id'       => $payment->uuid,
                'product_name'   => 'Collaboration Payment - ' . ($collaboration->campaign->title ?? 'Direct Collaboration'),
                'customer_email' => $request->user()->email,
                'customer_name'  => $request->user()->name,
            ]);

            if (!$gatewayResult['success']) {
                $payment->update(['status' => 'failed', 'notes' => $gatewayResult['error'] ?? 'Payment initiation failed']);

                return $this->errorResponse($gatewayResult['error'] ?? 'Payment initiation failed');
            }

            // Update payment with gateway transaction ID if provided
            if (isset($gatewayResult['transaction_id'])) {
                $payment->update(['gateway_transaction_id' => $gatewayResult['transaction_id']]);
            }

            // Build response data (matching PaymentController format)
            $responseData = [
                'payment_uuid' => $payment->uuid,
                'payment_url'  => $gatewayResult['payment_url'] ?? null,
                'gateway'      => $payment->gateway,
                'amount'       => $payment->amount,
            ];

            // For eSewa, include form parameters for frontend to build the form
            if ($payment->gateway === 'esewa' && isset($gatewayResult['form_params'])) {
                $responseData['form_params'] = $gatewayResult['form_params'];
            }

            return $this->successResponse($responseData);
        });
    }

    /**
     * Verify escrow payment for collaboration.
     *
     * Verify payment callback from gateway and update collaboration status to ESCROWED.
     *
     * @urlParam uuid string required Collaboration UUID. Example: 550e8400-e29b-41d4-a716-446655440000
     *
     * @queryParam data string eSewa payment data (base64). Example: eyJ0cmFuc2FjdGlvbl91dWlkIjoiLi4uIn0=
     * @queryParam pidx string Khalti payment index. Example: abc123xyz
     * @queryParam transaction_id string Gateway transaction ID. Example: 0007KMP
     *
     * @response 200 {
     *   "success": true,
     *   "message": "Payment verified successfully. Collaboration status updated to IN_PROGRESS.",
     *   "data": {
     *     "payment_uuid": "550e8400-e29b-41d4-a716-446655440000",
     *     "status": "completed",
     *     "collaboration_status": "IN_PROGRESS",
     *     "payment_status": "ESCROWED"
     *   }
     * }
     * @response 400 {
     *   "success": false,
     *   "message": "Payment verification failed"
     * }
     */
    public function verifyPayment(string $uuid, Request $request, PaymentService $paymentService): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        // Check if collaboration has a payment
        if (!$collaboration->payment_id) {
            return $this->errorResponse('No payment initiated for this collaboration', 400);
        }

        $payment = Payment::findOrFail($collaboration->payment_id);

        // Check if payment already verified
        if ($payment->status === 'completed') {
            return $this->errorResponse('Payment already verified', 400);
        }

        // Verify payment with gateway
        $verified = $paymentService->verifyPayment($payment, $request->all());

        if (!$verified) {
            $payment->update(['status' => 'failed']);

            return $this->errorResponse('Payment verification failed', 400);
        }

        return DB::transaction(function () use ($collaboration, $payment) {
            // Update payment status
            $payment->update([
                'status'  => 'completed',
                'paid_at' => now(),
            ]);

            // Update collaboration status
            $collaboration->update([
                'status'         => 'IN_PROGRESS',
                'payment_status' => 'ESCROWED',
            ]);

            // Load relationships for notifications
            $collaboration->load(['creator', 'brand']);

            // Send notification to creator - payment secured
            $this->notificationService->notifyPaymentEscrowed($collaboration->creator, [
                'uuid'       => $collaboration->uuid,
                'amount'     => $collaboration->agreed_price,
                'brand_name' => $collaboration->brand->name,
            ], false);

            // Send notification to brand users - payment confirmation
            $brandUsers = $collaboration->brand->users()->get();
            foreach ($brandUsers as $brandUser) {
                $this->notificationService->notifyPaymentEscrowed($brandUser, [
                    'uuid'         => $collaboration->uuid,
                    'amount'       => $collaboration->agreed_price,
                    'creator_name' => $collaboration->creator->name,
                ], true);
            }

            return $this->successResponse([
                'payment_uuid'         => $payment->uuid,
                'status'               => $payment->status,
                'collaboration_status' => $collaboration->status,
                'payment_status'       => $collaboration->payment_status,
            ], 'Payment verified successfully. Collaboration status updated to IN_PROGRESS.');
        });
    }
}
