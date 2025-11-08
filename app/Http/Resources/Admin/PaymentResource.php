<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid'                   => $this->uuid,
            'user_uuid'              => $this->user?->uuid,
            'organization_uuid'      => $this->organization?->uuid,
            'amount'                 => (float) $this->amount,
            'currency'               => $this->currency,
            'payment_gateway'        => strtoupper($this->gateway), // Map 'gateway' to 'payment_gateway' and uppercase
            'payment_method'         => strtoupper($this->gateway), // For now, same as gateway
            'payment_status'         => strtoupper($this->status), // Map 'status' to 'payment_status' and uppercase
            'transaction_type'       => $this->payment_type, // Map 'payment_type' to 'transaction_type'
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'gateway_response'       => $this->gateway_response,
            'description'            => $this->notes, // Map 'notes' to 'description'
            'metadata'               => $this->metadata,
            'refunded_at'            => $this->metadata['refund_date'] ?? null,
            'refund_amount'          => $this->status === 'REFUNDED' ? (float) $this->amount : null,
            'refund_reason'          => $this->metadata['refund_reason'] ?? null,
            'created_at'             => $this->created_at?->toIso8601String(),
            'updated_at'             => $this->updated_at?->toIso8601String(),

            // Include user information
            'user' => $this->when($this->relationLoaded('user'), function () {
                return [
                    'uuid'     => $this->user?->uuid,
                    'name'     => $this->user?->name,
                    'email'    => $this->user?->email,
                    'username' => $this->user?->username,
                ];
            }),

            // Include organization information
            'organization' => $this->when($this->relationLoaded('organization'), function () {
                return [
                    'uuid' => $this->organization?->uuid,
                    'name' => $this->organization?->name,
                ];
            }),

            // Include collaboration information
            'collaboration' => $this->when($this->relationLoaded('collaboration'), function () {
                return [
                    'uuid'  => $this->collaboration?->uuid,
                    'brief' => $this->collaboration?->brief,
                ];
            }),
        ];
    }
}
