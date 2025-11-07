<?php

namespace App\Http\Requests\CollabVista\Collaboration;

use Illuminate\Foundation\Http\FormRequest;

class RateCollaborationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Both creators and brands can rate collaborations
        return $this->user() && in_array($this->user()->user_type, ['CREATOR', 'BRAND']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Please provide a rating.',
            'rating.min'      => 'Rating must be between 1 and 5 stars.',
            'rating.max'      => 'Rating must be between 1 and 5 stars.',
            'review.max'      => 'The review cannot exceed 500 characters.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'rating' => 'star rating',
        ];
    }
}
