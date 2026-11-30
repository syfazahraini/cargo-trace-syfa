<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(ShipmentFilterRequest $request)
    {
        return ShipmentResource::collection($this->shipments->search($request->user(), $request->validated()));
    }

    public function store(StoreShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return (new ShipmentResource($shipment))->response()->setStatusCode(201);
    }

    public function show(Request $request, Shipment $shipment, EtaService $eta): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        $evaluation = $eta->evaluate($shipment);

        return (new ShipmentResource($shipment))->additional([
            'delay_evaluation' => [
                'is_delayed' => $evaluation['is_delayed'],
                'delay_hours' => $evaluation['delay_hours'],
                'severity' => $evaluation['severity']?->value,
                'threshold_breached' => $evaluation['threshold_breached'],
                'reason' => $evaluation['reason'],
            ],
        ])->response();
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        return new ShipmentResource($this->shipments->update($shipment, $request->validated(), $request->user()));
    }

    public function destroy(Request $request, Shipment $shipment): Response
    {
        $this->authorize('delete', $shipment);
        $this->shipments->delete($shipment, $request->user());

        return response()->noContent();
    }
}
