<?php

namespace App\Http\Requests\Camera;

use Closure;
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
        $credentialFreeRtspUrl = static function (string $attribute, mixed $value, Closure $fail): void {
            if (blank($value)) {
                return;
            }

            $parts = parse_url($value);
            if (
                ! is_array($parts)
                || ! in_array($parts['scheme'] ?? '', ['rtsp', 'rtsps'], true)
                || empty($parts['host'])
            ) {
                $fail('Enter a valid RTSP URL.');

                return;
            }

            if (isset($parts['user']) || isset($parts['pass'])) {
                $fail('Do not include credentials in a camera URL; store them in the device login.');
            }
        };

        return [
            'device_id' => ['required', 'uuid', 'exists:devices,id'],
            'location_id' => ['nullable', 'uuid', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'integer', 'min:1'],
            'mainstream_url_ref' => ['nullable', 'string', 'max:1000', $credentialFreeRtspUrl],
            'substream_url_ref' => ['nullable', 'string', 'max:1000', $credentialFreeRtspUrl],
            'recording_capable' => ['sometimes', 'boolean'],
            'supported_protocols' => ['sometimes', 'array'],
            'supported_protocols.*' => ['string', 'in:rtsp,onvif,vendor'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
