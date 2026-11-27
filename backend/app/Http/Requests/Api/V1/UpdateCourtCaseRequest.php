<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCourtCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'matter_id' => ['nullable', 'exists:matters,id'],
            'court_id' => ['nullable', 'exists:courts,id'],
            'case_number' => ['sometimes', 'string', 'max:255'],
            'cnr_number' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'case_type' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'filing_date' => ['nullable', 'date'],
        ];
    }
}