<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-master-data');
    }

    public function rules(): array
    {
        $id = $this->route('location')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'alpha_num', 'max:10', Rule::unique('locations', 'code')->ignore($id)],
            'type' => ['required', 'in:port,airport,warehouse,hub'],
            'city' => ['required', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }
}
