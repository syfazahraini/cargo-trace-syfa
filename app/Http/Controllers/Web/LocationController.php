<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        return view('locations.index', [
            'locations' => Location::orderBy('name')->paginate(15),
            // every location, for the map above the form
            'mapLocations' => Location::orderBy('name')->get(['id', 'name', 'type', 'city', 'country', 'latitude', 'longitude']),
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $location = Location::create($request->validated());
        $this->audit->log($request->user(), 'location.created', $location, null, [], $location->only(['name', 'country']));

        return back()->with('status', __('Location created.'));
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $old = $location->only(['name', 'latitude', 'longitude']);
        $location->update($request->validated());
        $this->audit->log($request->user(), 'location.updated', $location, null, $old, $location->only(['name', 'latitude', 'longitude']));

        return back()->with('status', __('Location updated.'));
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        try {
            $this->audit->log($request->user(), 'location.deleted', $location, null, $location->only(['name', 'country']));
            $location->delete();
        } catch (QueryException) {
            return back()->withErrors(['location' => __('This location is used by shipments and cannot be deleted.')]);
        }

        return back()->with('status', __('Location deleted.'));
    }
}
