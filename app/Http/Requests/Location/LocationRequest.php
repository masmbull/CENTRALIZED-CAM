<?php

namespace App\Http\Requests\Location;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Location;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $location = $this->route('location');

        return $location
            ? ($user->can('location.edit') || $user->hasLocationPermission($location))
            : $user->can('location.create');
    }

    public function rules(): array
    {
        return [
            'company_id' => ['nullable', 'uuid', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:company,building,floor,area'],
            'address' => ['nullable', 'string', 'max:500'],
            'path' => ['nullable', 'string', 'max:500'],
        ];
    }
}
