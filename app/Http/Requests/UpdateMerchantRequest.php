<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMerchantRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'               => ['sometimes', 'required', 'string', 'max:100', \Illuminate\Validation\Rule::unique('merchant_directories', 'name')->ignore($this->merchant)],
            'suggested_category' => ['nullable', 'string', 'max:100'],
            'description'        => ['nullable', 'string'],
        ];
    }
}
