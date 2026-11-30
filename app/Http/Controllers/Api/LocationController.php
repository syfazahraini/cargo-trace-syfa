<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function index()
    {
        return LocationResource::collection(Location::orderBy('name')->paginate(100));
    }

    public function store(LocationRequest $request, AuditService $audit): JsonResponse
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, [], $location->only(['name', 'country']));

        return (new LocationResource($location))->response()->setStatusCode(201);
    }
}
