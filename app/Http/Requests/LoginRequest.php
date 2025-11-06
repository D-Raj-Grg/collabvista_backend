<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required'    => 'Please provide your email or username',
            'password.required' => 'Please provide your password',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Support both 'email' and 'login' fields for backward compatibility
        // If email is provided but login is not, copy email to login field
        if ($this->has('email') && !$this->has('login')) {
            $this->merge([
                'login' => $this->input('email'),
            ]);
        }
    }
}
