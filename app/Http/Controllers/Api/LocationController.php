<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locations = Location::with('company', 'children', 'devices', 'cameras')
            ->whereNull('company_id')
            ->get();

        return response()->json(LocationResource::collection($locations));
    }

    public function store(LocationRequest $request): JsonResponse
    {
        $location = Location::create($request->validated());

        return response()->json(new LocationResource($location->load('company')), 201);
    }

    public function show(Request $request, Location $location): JsonResponse
    {
        $this->authorize('view', $location);

        return response()->json(new LocationResource($location->load('company', 'children', 'devices', 'cameras')));
    }

    public function update(LocationRequest $request, Location $location): JsonResponse
    {
        $this->authorize('update', $location);

        $location->update($request->validated());

        return response()->json(new LocationResource($location->load('company')));
    }

    public function destroy(Location $location): JsonResponse
    {
        $this->authorize('delete', $location);

        $location->delete();

        return response()->json(['message' => 'Location deleted']);
    }

    public function tree(Request $request): JsonResponse
    {
        $locations = Location::with('children')->whereNull('company_id')->get();

        return response()->json(LocationResource::collection($locations));
    }
}
