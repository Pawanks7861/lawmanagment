<?php

namespace App\Http\Requests\Api\V1;

use App\Rules\SafeEmail;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_type' => ['sometimes', 'in:individual,company,organization,other'],
            'name' => ['sometimes', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'alt_mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'max:255', new SafeEmail],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:255'],
            'preferred_language' => ['nullable', 'string', 'max:50'],
            'identification_details' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
            'onboarding_status' => ['nullable', 'string', 'max:50'],
            'assigned_advocate_id' => ['nullable', 'exists:users,id'],
        ];
    }
}