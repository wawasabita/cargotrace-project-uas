<?php

namespace App\Http\Requests;

use App\Enums\CorridorStatus;
use App\Enums\TransportMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorridorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isStaff();
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('waypoints') && is_string($this->input('waypoints_text'))) {
            $parsed = [];
            $lines = preg_split('/\r\n|\r|\n/', trim((string) $this->input('waypoints_text')));
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = array_map('trim', explode(',', $line, 3));
                if (count($parts) >= 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                    $parsed[] = [
                        'lat' => (float) $parts[0],
                        'lng' => (float) $parts[1],
                        'label' => $parts[2] ?? '',
                    ];
                }
            }
            $this->merge(['waypoints' => $parsed]);
        }

        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $corridor = $this->route('corridor');
        $creating = $this->isMethod('post');

        return [
            'code' => [
                $creating ? 'required' : 'sometimes',
                'string',
                'max:40',
                Rule::unique('route_corridors', 'code')->ignore($corridor),
            ],
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:120'],
            'transport_mode' => [$creating ? 'required' : 'sometimes', Rule::enum(TransportMode::class)],
            'status' => ['required', Rule::enum(CorridorStatus::class)],
            'advisory' => ['nullable', 'string', 'max:255'],
            'detour_corridor_id' => [
                'nullable',
                'exists:route_corridors,id',
                Rule::notIn($corridor ? [$corridor->id] : []),
            ],
            'extra_hours' => ['nullable', 'numeric', 'min:0', 'max:720'],
            'waypoints' => [$creating ? 'required' : 'sometimes', 'array', 'min:2', 'max:30'],
            'waypoints.*.lat' => ['required_with:waypoints', 'numeric', 'between:-90,90'],
            'waypoints.*.lng' => ['required_with:waypoints', 'numeric', 'between:-180,180'],
            'waypoints.*.label' => ['nullable', 'string', 'max:80'],
        ];
    }
}
