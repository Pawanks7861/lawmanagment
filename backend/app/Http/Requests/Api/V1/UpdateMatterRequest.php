<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMatterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'client_id' => ['sometimes', 'exists:clients,id'],
            'category_id' => ['nullable', 'exists:matter_categories,id'],
            'description' => ['nullable', 'string'],
            'assigned_advocate_id' => ['nullable', 'exists:users,id'],
            'opened_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:50'],
            'stage' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['open', 'on_hold', 'closed'])],
            'reason' => ['nullable', 'string', 'max:2000'],
            'fee_arrangement' => ['nullable', 'string', 'max:100'],
            'confidentiality' => ['nullable', 'string', 'max:50'],
        ];
    }
}