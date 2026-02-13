<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTenantAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fname' => 'required|string|max:255',
            'lname' => 'required|string|max:255',
            'email' => ['required','email',Rule::unique('users','email')],
            'password' => 'required|string|min:6|confirmed',
            'tenant_id' => 'required|exists:tenants,id',
        ];
    }
}
