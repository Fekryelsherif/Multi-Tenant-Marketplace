<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public endpoint
    }

    public function rules(): array
    {
        return [
            'tenant.name' => 'required|string|max:255',
            'tenant.domain' => 'required|string|unique:tenants,domain',
            'tenant.slug' => 'nullable|string|unique:tenants,slug',
            'tenant.settings' => 'sometimes|array',
            'plan_id' => ['required','integer','exists:subscription_plans,id'],
            'payment_method' => ['required', Rule::in(['stripe','offline'])],
            'auto_renew' => 'sometimes|boolean',
        ];
    }

    public function validatedTenant(): array
    {
        return $this->validated()['tenant'] ?? [];
    }
}