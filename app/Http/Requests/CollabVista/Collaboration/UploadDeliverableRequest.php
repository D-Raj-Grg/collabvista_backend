<?php

namespace App\Http\Requests\CollabVista\Collaboration;

use Illuminate\Foundation\Http\FormRequest;

class UploadDeliverableRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only creators can upload deliverables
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
            'file_paths'   => 'required|array|min:1',
            'file_paths.*' => 'required|string',
            'message'      => 'nullable|string|max:1000',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'file_paths.required'   => 'Please upload at least one deliverable file.',
            'file_paths.min'        => 'Please upload at least one deliverable file.',
            'file_paths.*.required' => 'Each file path is required.',
            'message.max'           => 'The message cannot exceed 1000 characters.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'file_paths' => 'deliverable files',
        ];
    }
}
