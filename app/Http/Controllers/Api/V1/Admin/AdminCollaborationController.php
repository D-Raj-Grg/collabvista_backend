<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Collaboration;
use App\Models\DisputeEvidence;
use App\Models\DisputeHistory;
use App\Models\ResolutionTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * @group Admin - Collaboration Management
 *
 * Admin APIs for managing collaborations and disputes.
 */
class AdminCollaborationController extends BaseApiController
{
    /**
     * Get all collaborations.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Collaboration::with(['creator', 'brand', 'campaign']);

        if ($request->has('status')) {
            $query->where('status', strtoupper($request->status));
        }

        $perPage = $request->input('per_page', 20);
        $collaborations = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($collaborations);
    }

    /**
     * Get collaboration details.
     */
    public function show(string $uuid): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand', 'campaign', 'payment'])
            ->firstOrFail();

        return $this->successResponse($collaboration);
    }

    /**
     * Get disputed collaborations.
     */
    public function disputed(Request $request): JsonResponse
    {
        $query = Collaboration::where('status', 'DISPUTED')
            ->with(['creator', 'brand', 'campaign']);

        $perPage = $request->input('per_page', 20);
        $collaborations = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->successResponse($collaborations);
    }

    /**
     * Resolve dispute.
     */
    public function resolve(string $uuid, Request $request): JsonResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'resolution_type'            => 'required|in:CREATOR_WIN,BRAND_WIN,SPLIT',
            'creator_percentage'         => 'required_if:resolution_type,SPLIT|nullable|numeric|min:0|max:100',
            'brand_percentage'           => 'required_if:resolution_type,SPLIT|nullable|numeric|min:0|max:100',
            'admin_notes'                => 'required|string|min:10',
            'refund_includes_commission' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $collaboration = Collaboration::where('uuid', $uuid)
            ->with(['creator', 'brand', 'payment'])
            ->firstOrFail();

        // Verify collaboration is in DISPUTED status
        if ($collaboration->status !== 'DISPUTED') {
            return $this->errorResponse('Only disputed collaborations can be resolved', 400);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($collaboration, $request) {
            $resolutionType = $request->resolution_type;
            $escrowAmount = $collaboration->agreed_price;
            $refundIncludesCommission = $request->input('refund_includes_commission', false);
            $commissionRate = 15.0; // Platform commission rate (15%)
            $creatorPayout = 0;
            $brandRefund = 0;

            // Calculate payouts based on resolution type
            switch ($resolutionType) {
                case 'CREATOR_WIN':
                    // Creator gets net amount (after commission)
                    $creatorPayout = $escrowAmount * (1 - $commissionRate / 100);
                    $brandRefund = 0;
                    break;

                case 'BRAND_WIN':
                    $creatorPayout = 0;
                    // Brand refund: full amount or minus commission based on fault
                    if ($refundIncludesCommission) {
                        $brandRefund = $escrowAmount; // Full refund (100%)
                    } else {
                        $brandRefund = $escrowAmount * (1 - $commissionRate / 100); // 85% refund
                    }
                    break;

                case 'SPLIT':
                    $creatorPercentage = $request->creator_percentage;
                    $brandPercentage = $request->brand_percentage;

                    // Validate percentages add up to 100
                    if (abs(($creatorPercentage + $brandPercentage) - 100) > 0.01) {
                        return $this->errorResponse('Creator and brand percentages must add up to 100%', 400);
                    }

                    // For split, calculate based on agreed price
                    $creatorPayout = ($escrowAmount * $creatorPercentage) / 100;

                    // Brand refund with optional commission
                    $brandBaseRefund = ($escrowAmount * $brandPercentage) / 100;
                    if ($refundIncludesCommission) {
                        $brandRefund = $brandBaseRefund; // Full percentage
                    } else {
                        $brandRefund = $brandBaseRefund * (1 - $commissionRate / 100); // Minus commission
                    }
                    break;
            }

            // Update collaboration with resolution details
            $collaboration->update([
                'status'                     => 'COMPLETED',
                'resolution_type'            => $resolutionType,
                'creator_percentage'         => $resolutionType === 'SPLIT' ? $request->creator_percentage : null,
                'brand_percentage'           => $resolutionType === 'SPLIT' ? $request->brand_percentage : null,
                'creator_payout'             => $creatorPayout,
                'brand_refund'               => $brandRefund,
                'refund_includes_commission' => $refundIncludesCommission,
                'resolved_at'                => now(),
                'resolved_by'                => $request->user()->id,
                'resolution_notes'           => $request->admin_notes,
            ]);

            // Process payouts using Organization Wallet system
            if ($creatorPayout > 0) {
                // Use creator organization wallet (not user wallet)
                $creatorWallet = \App\Models\OrganizationWallet::getOrCreate($collaboration->creator_organization_id);
                $creatorWallet->credit(
                    $creatorPayout,
                    'Dispute resolved - Payment released',
                    Collaboration::class,
                    $collaboration->id,
                    [
                        'collaboration_uuid' => $collaboration->uuid,
                        'resolution_type'    => $resolutionType,
                        'admin_notes'        => $request->admin_notes,
                    ]
                );
            }

            if ($brandRefund > 0) {
                // Use organization wallet for brand refunds
                $brandWallet = \App\Models\OrganizationWallet::getOrCreate($collaboration->brand_id);
                $brandWallet->credit(
                    $brandRefund,
                    'Dispute resolved - Refund issued',
                    Collaboration::class,
                    $collaboration->id,
                    [
                        'collaboration_uuid' => $collaboration->uuid,
                        'resolution_type'    => $resolutionType,
                        'admin_notes'        => $request->admin_notes,
                    ]
                );

                // Update payment status to refunded
                if ($collaboration->payment) {
                    $collaboration->payment->update(['status' => 'refunded']);
                }
                $collaboration->update(['payment_status' => 'REFUNDED']);
            }

            // Send notification emails to both creator and brand
            if ($creatorPayout > 0) {
                \Illuminate\Support\Facades\Mail::to($collaboration->creator->email)
                    ->send(new \App\Mail\DisputeResolvedNotification(
                        $collaboration,
                        $collaboration->creator,
                        'creator',
                        $creatorPayout
                    ));
            }

            if ($brandRefund > 0) {
                // Send email to the brand organization's owner
                $brandOwner = $collaboration->brand->owner;
                \Illuminate\Support\Facades\Mail::to($brandOwner->email)
                    ->send(new \App\Mail\DisputeResolvedNotification(
                        $collaboration,
                        $brandOwner,
                        'brand',
                        $brandRefund
                    ));
            }

            return $this->successResponse($collaboration, 'Dispute resolved successfully');
        });
    }

    /**
     * Cancel collaboration.
     */
    public function cancel(string $uuid, Request $request): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        $collaboration->update(['status' => 'CANCELLED']);

        return $this->successResponse(null, 'Collaboration cancelled successfully');
    }

    /**
     * Get dispute timeline/history.
     *
     * @group Admin - Dispute Management
     *
     * @urlParam uuid string required The collaboration UUID. Example: 9d8a7c6b-5e4f-3d2c-1b0a-9f8e7d6c5b4a
     */
    public function timeline(string $uuid): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        $timeline = DisputeHistory::timeline($collaboration->id)->get();

        // Transform for frontend
        $formattedTimeline = $timeline->map(function ($event) {
            return [
                'uuid'       => $event->uuid,
                'event_type' => $event->event_type,
                'actor'      => [
                    'name'  => $event->actor->name,
                    'type'  => $event->actor_type,
                    'email' => $event->actor->email,
                ],
                'description'   => $event->description,
                'event_data'    => $event->event_data,
                'timestamp'     => $event->created_at->toIso8601String(),
                'relative_time' => $event->created_at->diffForHumans(),
            ];
        });

        return $this->successResponse($formattedTimeline, 'Timeline retrieved successfully');
    }

    /**
     * Upload dispute evidence.
     *
     * @group Admin - Dispute Management
     *
     * @urlParam uuid string required The collaboration UUID. Example: 9d8a7c6b-5e4f-3d2c-1b0a-9f8e7d6c5b4a
     *
     * @bodyParam evidence_type string required Evidence type. Example: MESSAGE_SCREENSHOT
     * @bodyParam description string Evidence description. Example: Screenshot showing agreed timeline
     * @bodyParam file file required Evidence file (max 50MB). Must be: jpg, jpeg, png, pdf, mp4, mov, avi, doc, docx.
     */
    public function uploadEvidence(string $uuid, Request $request): JsonResponse
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'evidence_type' => 'required|in:MESSAGE_SCREENSHOT,DELIVERABLE_FILE,COMMUNICATION_LOG,CONTRACT_DOCUMENT,PAYMENT_PROOF,TIMELINE_SCREENSHOT,VIDEO_PROOF,OTHER',
            'description'   => 'nullable|string|max:1000',
            'file'          => 'required|file|max:50000|mimes:jpg,jpeg,png,pdf,mp4,mov,avi,doc,docx',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed', 422, $validator->errors()->toArray());
        }

        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        return DB::transaction(function () use ($collaboration, $request) {
            // Upload file
            $file = $request->file('file');
            $path = $file->store("dispute-evidence/{$collaboration->id}", 'private');

            $evidence = DisputeEvidence::create([
                'collaboration_id'   => $collaboration->id,
                'submitted_by'       => $request->user()->id,
                'submitted_by_party' => $request->user()->user_type,
                'evidence_type'      => $request->evidence_type,
                'file_path'          => $path,
                'file_name'          => $file->getClientOriginalName(),
                'file_mime_type'     => $file->getMimeType(),
                'file_size'          => $file->getSize(),
                'description'        => $request->description,
                'metadata'           => [
                    'original_name' => $file->getClientOriginalName(),
                    'uploaded_at'   => now()->toIso8601String(),
                ],
            ]);

            // Log to history
            DisputeHistory::create([
                'collaboration_id' => $collaboration->id,
                'event_type'       => 'EVIDENCE_ADDED',
                'actor_id'         => $request->user()->id,
                'actor_type'       => $request->user()->user_type,
                'description'      => "{$request->user()->name} uploaded {$request->evidence_type} evidence",
                'event_data'       => [
                    'evidence_uuid' => $evidence->uuid,
                    'file_name'     => $file->getClientOriginalName(),
                    'file_size'     => $evidence->file_size_human,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $this->successResponse($evidence, 'Evidence uploaded successfully');
        });
    }

    /**
     * List evidence for dispute.
     *
     * @group Admin - Dispute Management
     *
     * @urlParam uuid string required The collaboration UUID. Example: 9d8a7c6b-5e4f-3d2c-1b0a-9f8e7d6c5b4a
     */
    public function listEvidence(string $uuid): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();

        $evidence = DisputeEvidence::where('collaboration_id', $collaboration->id)
            ->with('submittedBy:id,name,email,user_type')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'uuid'            => $item->uuid,
                    'evidence_type'   => $item->evidence_type,
                    'file_name'       => $item->file_name,
                    'file_size'       => $item->file_size,
                    'file_size_human' => $item->file_size_human,
                    'file_mime_type'  => $item->file_mime_type,
                    'description'     => $item->description,
                    'notes'           => $item->notes,
                    'submitted_by'    => [
                        'name'  => $item->submittedBy->name,
                        'email' => $item->submittedBy->email,
                        'type'  => $item->submitted_by_party,
                    ],
                    'is_verified_by_admin' => $item->is_verified_by_admin,
                    'verified_at'          => $item->verified_at?->toIso8601String(),
                    'created_at'           => $item->created_at->toIso8601String(),
                    'relative_time'        => $item->created_at->diffForHumans(),
                ];
            });

        return $this->successResponse($evidence, 'Evidence retrieved successfully');
    }

    /**
     * Download evidence file.
     *
     * @group Admin - Dispute Management
     *
     * @urlParam uuid string required The collaboration UUID. Example: 9d8a7c6b-5e4f-3d2c-1b0a-9f8e7d6c5b4a
     * @urlParam evidenceUuid string required The evidence UUID. Example: 8c7b6a5d-4e3f-2d1c-0b9a-8f7e6d5c4b3a
     */
    public function downloadEvidence(string $uuid, string $evidenceUuid): Response
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();
        $evidence = DisputeEvidence::where('uuid', $evidenceUuid)
            ->where('collaboration_id', $collaboration->id)
            ->firstOrFail();

        if (!Storage::disk('private')->exists($evidence->file_path)) {
            abort(404, 'Evidence file not found');
        }

        return Storage::disk('private')->download($evidence->file_path, $evidence->file_name);
    }

    /**
     * Get resolution templates.
     *
     * @group Admin - Dispute Management
     *
     * @queryParam category string Filter by dispute category. Example: QUALITY_ISSUE
     */
    public function getResolutionTemplates(Request $request): JsonResponse
    {
        $query = ResolutionTemplate::active();

        if ($request->has('category')) {
            $query->forCategory($request->category);
        }

        $templates = $query->popular()->get();

        return $this->successResponse($templates, 'Resolution templates retrieved successfully');
    }

    /**
     * Apply resolution template.
     *
     * @group Admin - Dispute Management
     *
     * @urlParam uuid string required The collaboration UUID. Example: 9d8a7c6b-5e4f-3d2c-1b0a-9f8e7d6c5b4a
     * @urlParam templateUuid string required The template UUID. Example: 7b6a5d4c-3e2f-1d0c-9b8a-7f6e5d4c3b2a
     */
    public function applyTemplate(string $uuid, string $templateUuid): JsonResponse
    {
        $collaboration = Collaboration::where('uuid', $uuid)->firstOrFail();
        $template = ResolutionTemplate::where('uuid', $templateUuid)->firstOrFail();

        // Return template data for admin to review before applying
        $templateData = [
            'template'           => $template,
            'resolution_type'    => $template->resolution_type,
            'creator_percentage' => $template->creator_percentage,
            'brand_percentage'   => $template->brand_percentage,
            'notes_template'     => $template->notes_template,
            'calculated_amounts' => [
                'escrow_amount'  => $collaboration->agreed_price,
                'creator_payout' => $template->resolution_type === 'CREATOR_WIN'
                    ? $collaboration->agreed_price
                    : ($template->resolution_type === 'BRAND_WIN'
                        ? 0
                        : ($collaboration->agreed_price * $template->creator_percentage) / 100),
                'brand_refund' => $template->resolution_type === 'BRAND_WIN'
                    ? $collaboration->agreed_price
                    : ($template->resolution_type === 'CREATOR_WIN'
                        ? 0
                        : ($collaboration->agreed_price * $template->brand_percentage) / 100),
            ],
        ];

        // Increment template usage
        $template->incrementUsage();

        return $this->successResponse($templateData, 'Template data retrieved successfully');
    }

    /**
     * Get dispute analytics.
     *
     * @group Admin - Dispute Management
     *
     * @queryParam from date Filter from date. Example: 2025-05-01
     * @queryParam to date Filter to date. Example: 2025-11-06
     */
    public function analytics(Request $request): JsonResponse
    {
        $dateFrom = $request->input('from', now()->subMonths(6));
        $dateTo = $request->input('to', now());

        // Total disputes
        $totalDisputes = Collaboration::whereNotNull('disputed_at')->count();

        // Resolved this month
        $resolvedThisMonth = Collaboration::whereNotNull('resolved_at')
            ->whereMonth('resolved_at', now()->month)
            ->whereYear('resolved_at', now()->year)
            ->count();

        // Average resolution time in hours (support both MySQL and PostgreSQL)
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            $avgResolutionTime = Collaboration::whereNotNull('resolved_at')
                ->whereNotNull('disputed_at')
                ->selectRaw('AVG(EXTRACT(EPOCH FROM (resolved_at - disputed_at)) / 3600) as avg_hours')
                ->value('avg_hours') ?? 0;
        } else {
            // MySQL
            $avgResolutionTime = Collaboration::whereNotNull('resolved_at')
                ->whereNotNull('disputed_at')
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, disputed_at, resolved_at)) as avg_hours')
                ->value('avg_hours') ?? 0;
        }

        // Resolution type distribution
        $resolutionDistribution = Collaboration::whereNotNull('resolution_type')
            ->selectRaw('resolution_type as type, COUNT(*) as count')
            ->groupBy('resolution_type')
            ->get()
            ->map(function ($item) {
                return [
                    'type'  => $item->type,
                    'count' => $item->count,
                ];
            });

        // Category breakdown
        $categoryBreakdown = Collaboration::whereNotNull('dispute_category')
            ->selectRaw('dispute_category as category, COUNT(*) as count')
            ->groupBy('dispute_category')
            ->orderBy('count', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'category' => $item->category,
                    'count'    => $item->count,
                ];
            });

        // Monthly trend (last 6 months)
        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyTrend[] = [
                'month'           => $month->format('M Y'),
                'disputes_raised' => Collaboration::whereMonth('disputed_at', $month->month)
                    ->whereYear('disputed_at', $month->year)
                    ->count(),
                'disputes_resolved' => Collaboration::whereMonth('resolved_at', $month->month)
                    ->whereYear('resolved_at', $month->year)
                    ->count(),
            ];
        }

        // Satisfaction rate (convert 1-5 stars to percentage)
        $satisfactionData = Collaboration::whereNotNull('creator_resolution_rating')
            ->orWhereNotNull('brand_resolution_rating')
            ->selectRaw('AVG((COALESCE(creator_resolution_rating, 0) + COALESCE(brand_resolution_rating, 0)) / 2) * 20 as pct')
            ->first();
        $satisfactionRate = $satisfactionData->pct ?? 0;

        // Generate insights
        $insights = $this->generateInsights($totalDisputes, $resolvedThisMonth, $categoryBreakdown, $avgResolutionTime);

        return $this->successResponse([
            'total_disputes'          => $totalDisputes,
            'resolved_this_month'     => $resolvedThisMonth,
            'avg_resolution_hours'    => round($avgResolutionTime, 1),
            'satisfaction_rate'       => round($satisfactionRate, 1),
            'resolution_distribution' => $resolutionDistribution,
            'category_breakdown'      => $categoryBreakdown,
            'monthly_trend'           => $monthlyTrend,
            'insights'                => $insights,
        ], 'Analytics retrieved successfully');
    }

    /**
     * Generate AI-like insights from analytics data.
     */
    private function generateInsights(int $total, int $resolved, $categories, float $avgTime): array
    {
        $insights = [];

        // Most common category
        if ($categories->isNotEmpty()) {
            $topCategory = $categories->first();
            $percentage = $total > 0 ? round(($topCategory->count / $total) * 100, 1) : 0;
            $insights[] = [
                'title'       => 'Most Common Dispute Type',
                'description' => "{$topCategory->category} accounts for {$percentage}% of all disputes. Consider addressing this proactively with better guidelines or templates.",
                'type'        => 'warning',
            ];
        }

        // Resolution rate
        if ($total > 0) {
            $resolutionRate = round(($resolved / $total) * 100, 1);
            if ($resolutionRate < 50) {
                $insights[] = [
                    'title'       => 'Low Resolution Rate',
                    'description' => "Only {$resolutionRate}% of disputes resolved this month. Consider adding more admin resources or using resolution templates to speed up the process.",
                    'type'        => 'danger',
                ];
            } elseif ($resolutionRate > 80) {
                $insights[] = [
                    'title'       => 'Excellent Resolution Rate',
                    'description' => "Great job! {$resolutionRate}% of disputes resolved this month. Your team is handling disputes efficiently.",
                    'type'        => 'success',
                ];
            }
        }

        // Resolution time
        if ($avgTime > 0) {
            if ($avgTime < 24) {
                $insights[] = [
                    'title'       => 'Fast Resolution Times',
                    'description' => "Average resolution time is {$avgTime} hours. Quick resolutions improve user satisfaction.",
                    'type'        => 'success',
                ];
            } elseif ($avgTime > 72) {
                $insights[] = [
                    'title'       => 'Slow Resolution Times',
                    'description' => "Average resolution time is {$avgTime} hours. Consider streamlining your dispute review process.",
                    'type'        => 'warning',
                ];
            }
        }

        // No disputes
        if ($total === 0) {
            $insights[] = [
                'title'       => 'No Disputes',
                'description' => 'No disputes have been raised yet. This is great for platform health!',
                'type'        => 'success',
            ];
        }

        return $insights;
    }
}
