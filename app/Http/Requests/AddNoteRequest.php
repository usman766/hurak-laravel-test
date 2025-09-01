<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddNoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => [
                'required',
                'string',
                'min:1',
                'max:1000',
                'regex:/^[\w\s\.\,\!\?\-\(\)]+$/u' // Allow alphanumeric, spaces, and basic punctuation
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Note content is required.',
            'note.min' => 'Note must be at least 1 characters long.',
            'note.max' => 'Note cannot exceed 1000 characters.',
            'note.regex' => 'Note contains invalid characters. Only letters, numbers, spaces, and basic punctuation are allowed.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'note' => 'note content',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'note' => trim($this->note ?? ''),
        ]);
    }
}
