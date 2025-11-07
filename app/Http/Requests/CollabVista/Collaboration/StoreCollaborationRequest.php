<?php

namespace App\Http\Requests\CollabVista\Collaboration;

use Illuminate\Foundation\Http\FormRequest;

class StoreCollaborationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only brands can create collaboration requests
        return $this->user() && $this->user()->user_type === 'BRAND';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'creator_uuid'      => 'required|string|exists:users,uuid',
            'campaign_uuid'     => 'nullable|string|exists:campaigns,uuid',
            'service_uuid'      => 'nullable|string|exists:services,uuid',
            'brief'             => 'required|string|max:2000',
            'agreed_price'      => 'required|numeric|min:100',
            'deadline'          => 'required|date|after:today',
            'allowed_revisions' => 'nullable|integer|min:0|max:10',
            'deliverables'      => 'nullable|array',
            'deliverables.*'    => 'string|max:500',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'creator_uuid.required' => 'Please select a creator for this collaboration.',
            'creator_uuid.exists'   => 'The selected creator does not exist.',
            'brief.required'        => 'Please provide a project brief.',
            'brief.max'             => 'The project brief cannot exceed 2000 characters.',
            'agreed_price.required' => 'Please specify the agreed price.',
            'agreed_price.min'      => 'The minimum collaboration price is NPR 100.',
            'deadline.required'     => 'Please specify a deadline for this collaboration.',
            'deadline.after'        => 'The deadline must be a future date.',
            'allowed_revisions.max' => 'Maximum of 10 revisions allowed.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'creator_uuid'      => 'creator',
            'campaign_uuid'     => 'campaign',
            'service_uuid'      => 'service',
            'agreed_price'      => 'price',
            'allowed_revisions' => 'revisions',
        ];
    }
}
