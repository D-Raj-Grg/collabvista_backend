<?php

namespace App\Http\Requests\CollabVista\Collaboration;

use Illuminate\Foundation\Http\FormRequest;

class CounterOfferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only creators can send counter offers
        return $this->user() && $this->user()->user_type === 'CREATOR';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'agreed_price' => 'nullable|numeric|min:100',
            'deadline'     => 'nullable|date|after:today',
            'message'      => 'required|string|max:1000',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'agreed_price.min' => 'The counter offer price must be at least NPR 100.',
            'deadline.after'   => 'The proposed deadline must be a future date.',
            'message.required' => 'Please provide a message with your counter offer.',
            'message.max'      => 'The message cannot exceed 1000 characters.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'agreed_price' => 'counter offer price',
            'deadline'     => 'proposed deadline',
        ];
    }
}
