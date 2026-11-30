<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        return TrackingEventResource::collection($shipment->trackingEvents()->get());
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment, TrackingService $tracking): JsonResponse
    {
        $event = $tracking->add($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event))->response()->setStatusCode(201);
    }

    /** Map payload used by the shipment detail page (Leaflet). */
    public function map(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);
        $shipment->load(['origin', 'destination', 'trackingEvents']);

        return response()->json([
            'shipment' => ['id' => $shipment->id, 'number' => $shipment->shipment_number, 'mode' => $shipment->transport_mode->value],
            'origin' => ['name' => $shipment->origin->name, 'lat' => $shipment->origin->latitude, 'lng' => $shipment->origin->longitude],
            'destination' => ['name' => $shipment->destination->name, 'lat' => $shipment->destination->latitude, 'lng' => $shipment->destination->longitude],
            'events' => $shipment->trackingEvents
                ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
                ->values()
                ->map(fn ($e) => [
                    'type' => $e->event_type,
                    'label' => \App\Support\Label::of($e->event_type),
                    'status' => $e->status,
                    'at' => $e->occurred_at?->translatedFormat('d M Y H:i'),
                    'location' => $e->location_name,
                    'lat' => $e->latitude,
                    'lng' => $e->longitude,
                    'is_exception' => $e->is_exception,
                ]),
            'current' => $shipment->lastKnownPosition($shipment->trackingEvents),
        ]);
    }
}
