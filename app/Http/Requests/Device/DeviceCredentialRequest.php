<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

class DeviceCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $device = $this->route('device');

        return $user->can('device.edit')
            || optional($device->location)->id && $user->hasLocationPermission($device->location);
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:1'],
            'rtsp_url' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);

        return [
            'username' => $data['username'],
            'password' => $data['password'],
            'rtsp_url' => $data['rtsp_url'] ?? null,
        ];
    }
}
