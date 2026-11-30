<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReverseGeocodeController extends Controller
{
    public function __invoke(Request $request, GeocodingService $geocoding): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403, 'This action is unauthorized.');

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $geocoding->reverse((float) $data['lat'], (float) $data['lng']);

        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 503);
        }

        return response()->json([
            'data' => $result['result'],
            'message' => $result['result'] === null ? __('No results found for this query.') : null,
        ]);
    }
}
