<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;

class WeatherController extends Controller
{
    public function __invoke(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        $this->authorize('view', $shipment);

        $position = $shipment->lastKnownPosition();

        if ($position['latitude'] === null || $position['longitude'] === null) {
            return response()->json(['message' => __('This shipment has no known position yet.')], 422);
        }

        $result = $weather->current($position['latitude'], $position['longitude']);

        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 503);
        }

        return response()->json([
            'data' => $result['data'],
            'position' => ['name' => $position['location_name'], 'latitude' => $position['latitude'], 'longitude' => $position['longitude']],
            'message' => $result['data'] === null ? $result['error'] : null,
        ]);
    }
}
