<?php

namespace App\Http\Controllers\Web;

use App\Enums\RequestStatus;
use App\Enums\TransportMode;
use App\Http\Controllers\Controller;
use App\Models\ShipmentRequest;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Customers ask for a shipment and choose the operator (from their own region) who will handle it.
 * The operator rejects the request or turns it into a real shipment (ShipmentController::create/store).
 * Administrators can see every request but do not answer them.
 */
class ShipmentRequestController extends Controller
{
    /** Requests are handled from the Notifications page. */
    public function index(): RedirectResponse
    {
        return redirect()->route('notifications.index');
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->isCustomer(), 403);

        $region = trim((string) $request->user()->region);
        $operators = User::where('role', 'operator')->where('is_active', true)->orderBy('region')->orderBy('name')->get(['id', 'name', 'region']);
        $sameRegion = $region === ''
            ? collect()
            : $operators->filter(fn ($o) => mb_strtolower(trim((string) $o->region)) === mb_strtolower($region))->values();

        return view('requests.create', [
            'region' => $region,
            'locations' => \App\Models\Location::orderBy('name')->get(),
            'sameRegion' => $sameRegion,
            'otherRegions' => $operators->reject(fn ($o) => $sameRegion->contains('id', $o->id))->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);

        // A known origin location decides the transport mode.
        if ($origin = \App\Models\Location::where('name', (string) $request->input('origin_text'))->first()) {
            $request->merge(['transport_mode' => $origin->impliedMode()]);
        }

        $data = $request->validate([
            'operator_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'operator')->where('is_active', true))],
            'origin_text' => ['required', 'string', 'max:150'],
            'destination_text' => ['required', 'string', 'max:150', 'different:origin_text'],
            'transport_mode' => ['required', Rule::enum(TransportMode::class)],
            'cargo_type' => ['required', Rule::in(ShipmentRequest::CARGO_TYPES)],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'volume_cbm' => ['nullable', 'numeric', 'gt:0', 'max:100000000'],
            'preferred_departure_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $shipmentRequest = new ShipmentRequest($data);
        $shipmentRequest->customer_id = $request->user()->id;
        $shipmentRequest->status = RequestStatus::PENDING;
        $shipmentRequest->save();

        UserNotification::create([
            'user_id' => $data['operator_id'],
            'shipment_request_id' => $shipmentRequest->id,
            'type' => 'REQUEST',
            'title' => __('New shipment request from :name', ['name' => $request->user()->name]),
            'message' => __('From :origin to :destination · :cargo · :weight kg', [
                'origin' => $data['origin_text'], 'destination' => $data['destination_text'],
                'cargo' => __($data['cargo_type']), 'weight' => $data['weight_kg'],
            ]),
        ]);

        return redirect()->route('notifications.index')->with('status', __('Shipment request sent. The operator will review it.'));
    }

    /** The chosen operator says no (optionally with a reason). */
    public function reject(Request $request, ShipmentRequest $shipmentRequest): RedirectResponse
    {
        abort_unless($request->user()->isOperator() && $shipmentRequest->operator_id === $request->user()->id, 403);

        if (! in_array($shipmentRequest->status, [RequestStatus::PENDING, RequestStatus::PROCESSING], true)) {
            return back()->withErrors(['request' => __('This request has already been handled.')]);
        }

        $data = $request->validate(['response_note' => ['nullable', 'string', 'max:500']]);

        $shipmentRequest->status = RequestStatus::REJECTED;
        $shipmentRequest->response_note = $data['response_note'] ?? null;
        $shipmentRequest->save();

        $message = __('Your request from :origin to :destination was rejected by :operator.', [
            'origin' => $shipmentRequest->origin_text, 'destination' => $shipmentRequest->destination_text, 'operator' => $request->user()->name,
        ]);

        if ($shipmentRequest->response_note) {
            $message .= ' '.__('Reason: :note', ['note' => $shipmentRequest->response_note]);
        }

        UserNotification::create([
            'user_id' => $shipmentRequest->customer_id,
            'shipment_request_id' => $shipmentRequest->id,
            'type' => 'REQUEST',
            'title' => __('Your shipment request was rejected'),
            'message' => $message,
        ]);

        $this->markRead($request->user()->id, $shipmentRequest->id);

        return back()->with('status', __('Request rejected.'));
    }

    /** The chosen operator answers "I am working on it". */
    public function process(Request $request, ShipmentRequest $shipmentRequest): RedirectResponse
    {
        abort_unless($request->user()->isOperator() && $shipmentRequest->operator_id === $request->user()->id, 403);

        if ($shipmentRequest->status !== RequestStatus::PENDING) {
            return back()->withErrors(['request' => __('This request has already been handled.')]);
        }

        $shipmentRequest->status = RequestStatus::PROCESSING;
        $shipmentRequest->save();

        UserNotification::create([
            'user_id' => $shipmentRequest->customer_id,
            'shipment_request_id' => $shipmentRequest->id,
            'type' => 'REQUEST',
            'title' => __('Your shipment request is being processed'),
            'message' => __('Operator :operator is processing your request from :origin to :destination.', [
                'operator' => $request->user()->name, 'origin' => $shipmentRequest->origin_text, 'destination' => $shipmentRequest->destination_text,
            ]),
        ]);

        $this->markRead($request->user()->id, $shipmentRequest->id);

        return back()->with('status', __('Request marked as in process.'));
    }

    /** Replying counts as reading the operator's notification about the request. */
    private function markRead(int $userId, int $requestId): void
    {
        UserNotification::where('user_id', $userId)->where('shipment_request_id', $requestId)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
