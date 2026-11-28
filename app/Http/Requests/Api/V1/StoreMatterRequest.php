<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreMatterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'exists:clients,id'],
            'category_id' => ['nullable', 'exists:matter_categories,id'],
            'description' => ['nullable', 'string'],
            'assigned_advocate_id' => ['nullable', 'exists:users,id'],
            'opened_date' => ['nullable', 'date'],
            'priority' => ['nullable', 'string', 'max:50'],
            'stage' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'fee_arrangement' => ['nullable', 'string', 'max:100'],
            'confidentiality' => ['nullable', 'string', 'max:50'],
            'parties' => ['nullable', 'array'],
            'parties.*.party_id' => ['nullable', 'exists:parties,id'],
            'parties.*.name' => ['nullable', 'string', 'max:255'],
            'parties.*.party_type' => ['nullable', 'string', 'max:100'],
            'parties.*.mobile' => ['nullable', 'string', 'max:30'],
            'parties.*.side' => ['nullable', 'string', 'max:50'],
            'assignments' => ['nullable', 'array'],
            'assignments.*.user_id' => ['required_with:assignments', 'exists:users,id'],
            'assignments.*.role' => ['nullable', 'string', 'max:100'],
        ];
    }
}