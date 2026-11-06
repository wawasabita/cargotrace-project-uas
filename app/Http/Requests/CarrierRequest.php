<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-master-data');
    }

    public function rules(): array
    {
        $id = $this->route('carrier')?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('carriers', 'name')->ignore($id)],
            'code' => ['required', 'alpha_num', 'max:10', Rule::unique('carriers', 'code')->ignore($id)],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
