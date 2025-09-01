<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmailFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Filter out any non-expected parameters to avoid validation errors
        $allowedParams = ['status', 'type', 'date', 'search', 'per_page', 'page', 'date_from', 'date_to'];
        $filtered = [];
        
        foreach ($allowedParams as $param) {
            if ($this->has($param)) {
                $value = $this->get($param);
                // Don't include empty strings
                if ($value !== '' && $value !== null) {
                    $filtered[$param] = $value;
                }
            }
        }
        
        $this->replace($filtered);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => 'sometimes|nullable|string|in:pending,processed,forwarded,ignored,failed',
            'type' => 'sometimes|nullable|string|in:issue,sales,mixed,internal,irrelevant',
            'date' => 'sometimes|nullable|date|date_format:Y-m-d',
            'search' => 'sometimes|nullable|string|max:255',
            'per_page' => 'sometimes|nullable|integer|min:1|max:100',
            'page' => 'sometimes|nullable|integer|min:1',
            
            // Date range filters
            'date_from' => 'sometimes|nullable|date|date_format:Y-m-d|before_or_equal:date_to',
            'date_to' => 'sometimes|nullable|date|date_format:Y-m-d|after_or_equal:date_from',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Remove empty string values and convert to null
            $data = $this->all();
            foreach ($data as $key => $value) {
                if ($value === '') {
                    $this->getInputSource()->remove($key);
                }
            }
        });
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'status.in' => 'Status must be one of: pending, processed, forwarded, ignored, failed',
            'type.in' => 'Type must be one of: issue, sales, mixed, internal, irrelevant',
            'date.date_format' => 'Date must be in Y-m-d format (e.g., 2024-01-15)',
            'per_page.max' => 'Maximum 100 items per page allowed',
            'date_from.before_or_equal' => 'Start date must be before or equal to end date',
            'date_to.after_or_equal' => 'End date must be after or equal to start date',
        ];
    }

    /**
     * Get validated filters for repository
     */
    public function getFilters(): array
    {
        return $this->only(['status', 'type', 'date', 'search', 'date_from', 'date_to']);
    }

    /**
     * Get pagination parameters
     */
    public function getPaginationParams(): array
    {
        return [
            'per_page' => $this->get('per_page', 20),
            'page' => $this->get('page', 1),
        ];
    }
}
