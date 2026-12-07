<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'type' => $this->type,
            'address' => $this->address,
            'path' => $this->path,
            'parent' => $this->whenLoaded('company', fn () => $this->company->only(['id', 'name'])),
            'children' => LocationResource::collection($this->whenLoaded('children')),
            'device_count' => $this->whenLoaded('devices', fn () => $this->devices->count()),
            'camera_count' => $this->whenLoaded('cameras', fn () => $this->cameras->count()),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
