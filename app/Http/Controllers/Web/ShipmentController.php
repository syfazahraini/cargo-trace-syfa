<?php

namespace App\Http\Controllers\Web;

use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentFilterRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Enums\RequestStatus;
use App\Models\ShipmentRequest;
use App\Models\UserNotification;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(ShipmentFilterRequest $request): View
    {
        return view('shipments.index', [
            'shipments' => $this->shipments->search($request->user(), $request->validated()),
            'filters' => $request->validated(),
            'carriers' => Carrier::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** CSV export of the shipments the user may see, using the same filters as the list page. */
    public function export(ShipmentFilterRequest $request): StreamedResponse
    {
        $query = Shipment::query()
            ->visibleTo($request->user())
            ->filter($request->validated())
            ->with(['customer', 'carrier', 'origin', 'destination']);

        $safe = function (mixed $value): string {
            $text = (string) $value;

            // Prevent spreadsheet formula injection.
            return $text !== '' && in_array($text[0], ['=', '+', '-', '@'], true) ? "'".$text : $text;
        };

        return response()->streamDownload(function () use ($query, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
            fputcsv($out, [
                'Shipment number', 'Customer', 'Carrier', 'Origin', 'Destination', 'Mode', 'Cargo type', 'Weight (kg)',
                'Volume (m3)', 'Status', 'Expected departure', 'Expected arrival', 'Estimated arrival',
                'Delayed', 'Delay (hours)', 'Delay severity',
            ]);

            $query->chunkById(200, function ($rows) use ($out, $safe) {
                foreach ($rows as $s) {
                    fputcsv($out, array_map($safe, [
                        $s->shipment_number, $s->customer?->name, $s->carrier?->name, $s->origin?->name, $s->destination?->name,
                        $s->transport_mode->value, $s->cargo_type, $s->weight_kg, $s->volume_cbm, $s->status->value,
                        $s->expected_departure_at?->format('Y-m-d H:i'), $s->expected_arrival_at?->format('Y-m-d H:i'),
                        $s->estimated_arrival_at?->format('Y-m-d H:i'),
                        $s->is_delayed ? 'yes' : 'no', $s->delay_hours, $s->delay_severity?->value,
                    ]));
                }
            });

            fclose($out);
        }, 'cargotrace-shipments-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Shipment::class);

        $shipment = new Shipment;
        $fromRequest = null;

        // "Create shipment from this request": pre-fill the form with what the customer asked for.
        if ($request->filled('request')) {
            $fromRequest = $this->pendingRequestFor($request, $request->integer('request'));
            $origin = \App\Models\Location::where('name', $fromRequest->origin_text)->first();
            $destination = \App\Models\Location::where('name', $fromRequest->destination_text)->first();
            $shipment = new Shipment([
                'origin_id' => $origin?->id,
                'destination_id' => $destination?->id,
                'customer_id' => $fromRequest->customer_id,
                'transport_mode' => $origin?->impliedMode() ?? $fromRequest->transport_mode->value,
                'cargo_type' => $fromRequest->cargo_type,
                'weight_kg' => $fromRequest->weight_kg,
                'volume_cbm' => $fromRequest->volume_cbm,
                'notes' => $fromRequest->notes,
                'expected_departure_at' => $fromRequest->preferred_departure_date?->copy()->setTime(8, 0),
            ]);
        }

        return view('shipments.form', ['shipment' => $shipment, 'fromRequest' => $fromRequest, ...$this->formData()]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $requestId = Arr::pull($data, 'request_id');
        $fromRequest = $requestId ? $this->pendingRequestFor($request, (int) $requestId) : null;

        $shipment = $this->shipments->create($data, $request->user());

        if ($fromRequest) {
            $fromRequest->status = RequestStatus::ACCEPTED;
            $fromRequest->shipment_id = $shipment->id;
            $fromRequest->save();

            UserNotification::create([
                'user_id' => $fromRequest->customer_id,
                'shipment_id' => $shipment->id,
                'shipment_request_id' => $fromRequest->id,
                'type' => 'REQUEST',
                'title' => __('Your shipment request was accepted: :number', ['number' => $shipment->shipment_number]),
                'message' => __('From :origin to :destination · :cargo · :weight kg', [
                    'origin' => $fromRequest->origin_text, 'destination' => $fromRequest->destination_text,
                    'cargo' => __($fromRequest->cargo_type), 'weight' => $fromRequest->weight_kg,
                ]),
            ]);

            UserNotification::where('user_id', $request->user()->id)->where('shipment_request_id', $fromRequest->id)->whereNull('read_at')->update(['read_at' => now()]);
        }

        return redirect()->route('shipments.show', $shipment)->with('status', __('Shipment created.'));
    }

    public function show(Shipment $shipment, EtaService $eta): View
    {
        $this->authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'operator', 'items', 'trackingEvents', 'exceptions']);

        return view('shipments.show', [
            'shipment' => $shipment,
            'delay' => $eta->evaluate($shipment),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);
        $shipment->load('items');

        return view('shipments.form', ['shipment' => $shipment, ...$this->formData()]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipments->update($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('status', __('Shipment updated.'));
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);
        $this->shipments->delete($shipment, $request->user());

        return redirect()->route('shipments.index')->with('status', __('Shipment deleted.'));
    }

    /** Status transition (validated by the lifecycle rules in the service layer). */
    public function transition(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $data = $request->validate(['status' => ['required', Rule::enum(ShipmentStatus::class)]]);
        $this->shipments->changeStatus($shipment, ShipmentStatus::from($data['status']), $request->user());

        return back()->with('status', __('Status changed to :status.', ['status' => \App\Support\Label::of($data['status'])]));
    }

    /** @return array<string, mixed> */
    /** The request must be pending and addressed to the logged-in operator. */
    private function pendingRequestFor(Request $request, int $id): ShipmentRequest
    {
        $fromRequest = ShipmentRequest::with('customer')->find($id);

        abort_unless(
            $fromRequest && in_array($fromRequest->status, [RequestStatus::PENDING, RequestStatus::PROCESSING], true) && $fromRequest->operator_id === $request->user()->id,
            403
        );

        return $fromRequest;
    }

    private function formData(): array
    {
        return [
            'customers' => User::where('role', 'customer')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'company']),
            'operators' => User::whereIn('role', ['admin', 'operator'])->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(['id', 'name', 'mode']),
            'locations' => Location::orderBy('name')->get(['id', 'name', 'country']),
        ];
    }
}
