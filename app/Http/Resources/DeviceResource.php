<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'name' => $this->name,
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'type' => $this->type,
            'ip_address' => $this->ip_address,
            'port' => $this->port,
            'protocol' => $this->protocol,
            'onvif_supported' => $this->onvif_supported,
            'recording_capable' => $this->recording_capable,
            'last_connected_at' => $this->last_connected_at?->toISOString(),
            'last_error' => $this->last_error,
            'status' => $this->status,
            'health_check_interval_sec' => $this->health_check_interval_sec,
            'credentials_configured' => $this->whenLoaded('credential', fn () => $this->credential !== null),
            'location' => $this->whenLoaded('location', fn () => $this->location->only(['id', 'name', 'type'])),
            'credential' => $this->when($request->user()->can('device.view-credentials'), fn () => [
                'credential_version' => $this->credential?->credential_version,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
