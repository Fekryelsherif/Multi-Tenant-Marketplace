<?php

namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

class CommissionRateUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rate' => 'sometimes|numeric|min:0',
            'is_active' => 'boolean',
        ];
    }
}
