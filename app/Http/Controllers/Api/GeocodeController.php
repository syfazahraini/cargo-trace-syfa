<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeocodeController extends Controller
{
    public function __invoke(Request $request, GeocodingService $geocoding): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403, 'This action is unauthorized.');

        $data = $request->validate(['q' => ['required', 'string', 'min:2', 'max:150']]);
        $result = $geocoding->search($data['q']);

        if (! $result['ok']) {
            return response()->json(['message' => $result['error']], 503);
        }

        return response()->json([
            'data' => $result['results'],
            'message' => $result['results'] === [] ? __('No results found for this query.') : null,
        ]);
    }
}
