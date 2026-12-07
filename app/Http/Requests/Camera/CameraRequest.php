<?php

namespace App\Http\Requests\Camera;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Camera;

class CameraRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        $camera = $this->route('camera');

        return $camera
            ? ($user->can('camera.edit') || $user->hasCameraPermission($camera))
            : $user->can('camera.create');
    }

    public function rules(): array
    {
        return [
            'device_id' => ['required', 'uuid', 'exists:devices,id'],
            'location_id' => ['nullable', 'uuid', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'integer', 'min:1'],
            'mainstream_url_ref' => ['nullable', 'string', 'max:1000'],
            'substream_url_ref' => ['nullable', 'string', 'max:1000'],
            'recording_capable' => ['sometimes', 'boolean'],
            'supported_protocols' => ['sometimes', 'array'],
            'supported_protocols.*' => ['string', 'in:rtsp,onvif,vendor'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
