<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    public function index()
    {
        return CarrierResource::collection(Carrier::orderBy('name')->paginate(50));
    }

    public function store(CarrierRequest $request, AuditService $audit): JsonResponse
    {
        $carrier = Carrier::create($request->validated());
        $audit->log($request->user(), 'carrier.created', $carrier, null, [], $carrier->only(['name', 'code']));

        return (new CarrierResource($carrier))->response()->setStatusCode(201);
    }
}
