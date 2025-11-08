<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayoutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid'        => $this->uuid,
            'user_uuid'   => $this->user?->uuid,
            'amount'      => (float) $this->amount,
            'method'      => strtoupper($this->method), // Uppercase method name
            'status'      => $this->status, // Already uppercase in DB
            'admin_note'  => $this->admin_note,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at'  => $this->created_at?->toIso8601String(),
            'updated_at'  => $this->updated_at?->toIso8601String(),

            // Include user information
            'user' => $this->when($this->relationLoaded('user'), function () {
                return [
                    'uuid'     => $this->user?->uuid,
                    'name'     => $this->user?->name,
                    'email'    => $this->user?->email,
                    'username' => $this->user?->username,
                ];
            }),

            // Include approver information
            'approver' => $this->when($this->relationLoaded('approver'), function () {
                return [
                    'uuid'  => $this->approver?->uuid,
                    'name'  => $this->approver?->name,
                    'email' => $this->approver?->email,
                ];
            }),

            // Include account details (only for detail view, hidden from list)
            'account_details' => $this->when($request->routeIs('admin.payouts.show'), $this->account_details),

            // Include payment if exists
            'payment' => $this->when($this->relationLoaded('payment') && $this->payment, function () {
                return [
                    'uuid'   => $this->payment?->uuid,
                    'status' => $this->payment?->status,
                    'amount' => (float) $this->payment?->amount,
                ];
            }),
        ];
    }
}
