<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        return view('carriers.index', ['carriers' => Carrier::withCount('shipments')->orderBy('name')->paginate(15)]);
    }

    public function store(CarrierRequest $request): RedirectResponse
    {
        $carrier = Carrier::create($request->validated());
        $this->audit->log($request->user(), 'carrier.created', $carrier, null, [], $carrier->only(['name', 'code']));

        return back()->with('status', __('Carrier created.'));
    }

    public function update(CarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $old = $carrier->only(['name', 'code', 'is_active']);
        $carrier->update($request->validated());
        $this->audit->log($request->user(), 'carrier.updated', $carrier, null, $old, $carrier->only(['name', 'code', 'is_active']));

        return back()->with('status', __('Carrier updated.'));
    }

    public function destroy(Request $request, Carrier $carrier): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($carrier->shipments()->exists()) {
            return back()->withErrors(['carrier' => __('This carrier still has shipments. Deactivate it instead of deleting it.')]);
        }

        $this->audit->log($request->user(), 'carrier.deleted', $carrier, null, $carrier->only(['name', 'code']));
        $carrier->delete();

        return back()->with('status', __('Carrier deleted.'));
    }
}
