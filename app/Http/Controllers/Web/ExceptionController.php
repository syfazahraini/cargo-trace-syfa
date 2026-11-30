<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    /** Staff see every exception; customers only see the exceptions of their own shipments. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $values = fn (string $enum) => array_map(fn ($c) => $c->value, $enum::cases());

        $query = ShipmentException::with('shipment')
            ->whereHas('shipment', fn (Builder $q) => $q->visibleTo($user))
            ->latest('detected_at');

        if (in_array($request->query('status'), $values(ExceptionStatus::class), true)) {
            $query->where('status', $request->query('status'));
        }
        if (in_array($request->query('severity'), $values(Severity::class), true)) {
            $query->where('severity', $request->query('severity'));
        }
        if (in_array($request->query('type'), $values(ExceptionType::class), true)) {
            $query->where('type', $request->query('type'));
        }
        if (is_string($request->query('q')) && trim($request->query('q')) !== '') {
            $term = mb_substr(trim($request->query('q')), 0, 100);
            $query->whereHas('shipment', fn (Builder $q) => $q->where('shipment_number', 'like', "%{$term}%"));
        }

        return view('exceptions.index', ['exceptions' => $query->paginate(15)->withQueryString()]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment, ExceptionService $service): RedirectResponse
    {
        $service->report($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', __('Exception reported.'));
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $service): RedirectResponse
    {
        $service->update($exception, $request->validated(), $request->user());

        return back()->with('status', __('Exception updated.'));
    }
}
