<?php

namespace App\Http\Requests\TenantApplication;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Only listings the public can see, and a room of that listing.
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')->where('is_published', true)->whereNull('deleted_at')],
            'unit_type_id' => [
                'nullable',
                'integer',
                Rule::exists('unit_types', 'id')
                    ->where('property_id', (int) $this->input('property_id'))
                    ->where('is_published', true)
                    ->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+[1-9]\d{7,14}$/'],
            // Not unique:users here — that would tell anyone which emails have
            // accounts. A clash is handled when staff convert the application.
            'email' => ['nullable', 'email', 'max:255'],
            'id_card_number' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+[1-9]\d{7,14}$/'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'consent' => ['accepted'],
            'receipt' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
        ];
    }
}
