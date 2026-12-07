<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Device;

class DeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $device = $this->route('device');

        return $device
            ? ($user->can('device.edit') || optional($device->location)->id && $user->hasLocationPermission($device->location))
            : $user->can('device.create');
    }

    public function rules(): array
    {
        return [
            'location_id' => ['required', 'uuid', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'manufacturer' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'string', 'in:dvr,nvr,ipc,encoder'],
            'ip_address' => ['required', 'ip'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'protocol' => ['required', 'string', 'in:rtsp,onvif,vendor'],
            'onvif_supported' => ['sometimes', 'boolean'],
            'recording_capable' => ['sometimes', 'boolean'],
            'health_check_interval_sec' => ['sometimes', 'integer', 'min:30'],
        ];
    }
}
