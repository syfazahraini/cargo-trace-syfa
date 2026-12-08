<?php

namespace Database\Seeders;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AuditService;
use App\Services\EtaService;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Demo data: 3 roles, carriers, locations and ~36 shipments covering every status,
 * on-time and delayed (LOW/MEDIUM/HIGH) cases, and open/resolved exceptions.
 * All data is synthetic. Positions are linear interpolations between origin and destination.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);

        $admin = $this->user('Syfa Admin', 'admin@cargotrace.test', UserRole::ADMIN, 'CargoTrace HQ');
        $operators = [
            $this->user('Rina Operator', 'operator1@cargotrace.test', UserRole::OPERATOR, 'CargoTrace Ops'),
            $this->user('Dimas Operator', 'operator2@cargotrace.test', UserRole::OPERATOR, 'CargoTrace Ops'),
        ];
        $customers = [
            $this->user('PT Sinar Niaga', 'customer1@cargotrace.test', UserRole::CUSTOMER, 'PT Sinar Niaga'),
            $this->user('Delta Foods', 'customer2@cargotrace.test', UserRole::CUSTOMER, 'Delta Foods'),
            $this->user('Nusa Textile', 'customer3@cargotrace.test', UserRole::CUSTOMER, 'Nusa Textile'),
            $this->user('Arka Medical', 'customer4@cargotrace.test', UserRole::CUSTOMER, 'Arka Medical'),
        ];

        $carriers = [];
        foreach ([
            ['Samudera Link', 'SML', 'SEA'], ['OceanBridge Global', 'OBG', 'SEA'],
            ['AeroCargo Nusantara', 'ACN', 'AIR'], ['SkyFreight Asia', 'SFA', 'AIR'],
            ['TransLand Express', 'TLE', 'LAND'],
        ] as [$name, $code, $mode]) {
            $carriers[$code] = Carrier::updateOrCreate(['code' => $code], [
                'name' => $name, 'mode' => $mode, 'contact_email' => strtolower($code).'@carrier.test', 'is_active' => true,
            ]);
        }

        $locations = [];
        foreach ([
            ['Port of Tanjung Priok', 'PORT', 'Jakarta', 'Indonesia', -6.1045, 106.8827],
            ['Port of Belawan', 'PORT', 'Medan', 'Indonesia', 3.7833, 98.6833],
            ['Port of Tanjung Perak', 'PORT', 'Surabaya', 'Indonesia', -7.2000, 112.7300],
            ['Port of Singapore', 'PORT', 'Singapore', 'Singapore', 1.2644, 103.8222],
            ['Port Klang', 'PORT', 'Klang', 'Malaysia', 3.0006, 101.3920],
            ['Port of Rotterdam', 'PORT', 'Rotterdam', 'Netherlands', 51.9496, 4.1427],
            ['Port of Hamburg', 'PORT', 'Hamburg', 'Germany', 53.5461, 9.9661],
            ['Port of Los Angeles', 'PORT', 'Los Angeles', 'United States', 33.7292, -118.2620],
            ['Port of Shanghai', 'PORT', 'Shanghai', 'China', 31.2304, 121.4737],
            ['Port Botany', 'PORT', 'Sydney', 'Australia', -33.9714, 151.2203],
            ['Jebel Ali Port', 'PORT', 'Dubai', 'United Arab Emirates', 25.0118, 55.0617],
            ['Changi Airport', 'AIRPORT', 'Singapore', 'Singapore', 1.3644, 103.9915],
            ['Frankfurt Airport', 'AIRPORT', 'Frankfurt', 'Germany', 50.0379, 8.5622],
            ['Los Angeles Intl Airport', 'AIRPORT', 'Los Angeles', 'United States', 33.9416, -118.4085],
            ['Chicago Distribution Center', 'WAREHOUSE', 'Chicago', 'United States', 41.8781, -87.6298],
            ['Dallas Distribution Center', 'WAREHOUSE', 'Dallas', 'United States', 32.7767, -96.7970],
        ] as [$name, $type, $city, $country, $lat, $lng]) {
            $locations[$name] = Location::updateOrCreate(['name' => $name, 'country' => $country], [
                'type' => $type, 'city' => $city, 'latitude' => $lat, 'longitude' => $lng,
            ]);
        }

        // [origin, destination, mode, carrier code, duration in hours]
        $routes = [
            ['Port of Tanjung Priok', 'Port of Rotterdam', 'SEA', 'SML', 672],
            ['Port of Singapore', 'Port of Hamburg', 'SEA', 'OBG', 624],
            ['Changi Airport', 'Frankfurt Airport', 'AIR', 'ACN', 36],
            ['Port of Shanghai', 'Port of Los Angeles', 'SEA', 'OBG', 384],
            ['Chicago Distribution Center', 'Dallas Distribution Center', 'LAND', 'TLE', 30],
            ['Port Klang', 'Jebel Ali Port', 'SEA', 'SML', 288],
            ['Changi Airport', 'Los Angeles Intl Airport', 'AIR', 'SFA', 48],
            ['Port of Tanjung Priok', 'Port Botany', 'SEA', 'SML', 336],
            ['Port of Belawan', 'Port of Rotterdam', 'SEA', 'OBG', 720],
            ['Port of Tanjung Perak', 'Port of Los Angeles', 'SEA', 'SML', 528],
        ];

        $stages = ['DELIVERED', 'IN_TRANSIT', 'IN_TRANSIT', 'DELIVERED', 'PICKED_UP', 'IN_TRANSIT', 'BOOKED', 'DELIVERED', 'IN_TRANSIT', 'CREATED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];
        $extras = [0, 0, 3, 9, 17, 0, 30, 5, 50, 0, 26, 0];
        $cargo = ['Electronics', 'Textiles', 'Frozen food', 'Medical supplies', 'Auto parts', 'Industrial machinery'];
        $exceptionTypes = ExceptionType::cases();

        $eta = app(EtaService::class);
        $audit = app(AuditService::class);
        $notifications = app(NotificationService::class);
        $now = now();

        for ($i = 0; $i < 36; $i++) {
            $route = $routes[$i % count($routes)];
            $stage = $stages[$i % count($stages)];
            $extra = $extras[$i % count($extras)];
            $duration = $route[4];
            $origin = $locations[$route[0]];
            $destination = $locations[$route[1]];
            $operator = $operators[$i % 2];
            $customer = $customers[$i % count($customers)];

            $progress = 0.0;
            switch ($stage) {
                case 'DELIVERED':
                    $departure = $now->copy()->subHours($duration + mt_rand(60, 240));
                    $progress = 1.0;
                    break;
                case 'IN_TRANSIT':
                    $progress = mt_rand(15, 90) / 100;
                    $departure = $now->copy()->subHours((int) round($duration * $progress));
                    break;
                case 'PICKED_UP':
                    $departure = $now->copy()->addHours(mt_rand(2, 10));
                    break;
                case 'BOOKED':
                    $departure = $now->copy()->addDays(mt_rand(2, 6));
                    break;
                default:
                    $departure = $now->copy()->addDays(mt_rand(5, 12));
            }

            $expectedArrival = $departure->copy()->addHours($duration);
            $deliveredAt = $stage === 'DELIVERED' ? $expectedArrival->copy()->addHours($extra) : null;

            $shipment = new Shipment([
                'shipment_number' => sprintf('CT-%s-%05d', $now->format('Y'), 100 + $i),
                'customer_id' => $customer->id,
                'carrier_id' => $carriers[$route[3]]->id,
                'origin_id' => $origin->id,
                'destination_id' => $destination->id,
                'operator_id' => $operator->id,
                'transport_mode' => $route[2],
                'cargo_type' => $cargo[$i % count($cargo)],
                'weight_kg' => mt_rand(8, 400) * 100,
                'volume_cbm' => mt_rand(20, 900) / 10,
                'expected_departure_at' => $departure,
                'expected_arrival_at' => $expectedArrival,
            ]);
            $shipment->created_by = $operator->id;
            $shipment->status = ShipmentStatus::from($stage);
            $shipment->estimated_arrival_at = $deliveredAt ?? $expectedArrival->copy()->addHours(in_array($stage, ['IN_TRANSIT', 'PICKED_UP'], true) ? $extra : 0);
            $shipment->delivered_at = $deliveredAt;
            $shipment->save();

            for ($k = 0; $k < 1 + $i % 3; $k++) {
                $shipment->items()->create([
                    'description' => $cargo[($i + $k) % count($cargo)].' - lot '.($k + 1),
                    'quantity' => mt_rand(1, 40),
                    'weight_kg' => mt_rand(5, 90) * 10,
                ]);
            }

            // ---- tracking timeline (append-only history) ----
            $createdAt = $departure->copy()->subDays(4)->min($now->copy()->subDays(1));
            $bookedAt = $createdAt->copy()->addHours(12);
            $pickupAt = $departure->copy()->subHours(6)->min($now->copy()->subHour())->max($bookedAt->copy()->addHour());

            $event = function (string $type, Carbon $at, ?string $text, ?float $lat, ?float $lng, ?string $place, bool $isException = false) use ($shipment, $operator, $stage) {
                $shipment->trackingEvents()->create([
                    'event_type' => $type,
                    'status' => in_array($type, ShipmentStatus::values(), true) ? $type : $stage,
                    'occurred_at' => $at,
                    'location_name' => $place,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'description' => $text,
                    'is_exception' => $isException,
                    'eta_snapshot' => $shipment->estimated_arrival_at,
                    'created_by' => $operator->id,
                ]);
            };
            $lerp = fn (float $a, float $b, float $f): float => round($a + ($b - $a) * $f, 6);
            $at = fn (float $f): array => [
                $lerp($origin->latitude, $destination->latitude, $f),
                $lerp($origin->longitude, $destination->longitude, $f),
            ];

            $event('CREATED', $createdAt, 'Shipment created.', $origin->latitude, $origin->longitude, $origin->name);

            if ($stage !== 'CREATED') {
                $event('BOOKED', $bookedAt, 'Booking confirmed by '.$carriers[$route[3]]->name.'.', $origin->latitude, $origin->longitude, $origin->name);
            }
            if (in_array($stage, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                $event('PICKED_UP', $pickupAt, 'Cargo picked up and gate-in completed.', $origin->latitude, $origin->longitude, $origin->name);
            }
            if (in_array($stage, ['IN_TRANSIT', 'DELIVERED'], true)) {
                $event('IN_TRANSIT', $departure, 'Departed origin.', $origin->latitude, $origin->longitude, $origin->name);

                foreach ([0.2, 0.4, 0.6, 0.8] as $f) {
                    $when = $departure->copy()->addHours((int) round($duration * $f));
                    if ($f < $progress && $when->lt($now->copy()->subHour())) {
                        [$lat, $lng] = $at($f);
                        $event('LOCATION_UPDATE', $when, 'Position update ('.(int) ($f * 100).'% of the route).', $lat, $lng, 'En route');
                    }
                }
            }

            if ($stage === 'DELIVERED') {
                $event('DELIVERED', $deliveredAt, 'Delivered and signed by consignee.', $destination->latitude, $destination->longitude, $destination->name);
            }

            // ---- exceptions on delayed shipments ----
            if ($extra >= 9 && in_array($stage, ['IN_TRANSIT', 'DELIVERED'], true)) {
                $type = $exceptionTypes[$i % count($exceptionTypes)];
                $severity = $extra > 24 ? Severity::HIGH : ($extra > 6 ? Severity::MEDIUM : Severity::LOW);
                $detected = $departure->copy()->addHours((int) round($duration * 0.3))->min($now->copy()->subHours(2));
                $resolved = $stage === 'DELIVERED';

                $exception = new ShipmentException([
                    'type' => $type->value,
                    'severity' => $severity->value,
                    'description' => str_replace('_', ' ', ucfirst(strtolower($type->value))).' reported while the cargo was en route.',
                ]);
                $exception->shipment_id = $shipment->id;
                $exception->status = $resolved ? ExceptionStatus::RESOLVED : ($i % 2 ? ExceptionStatus::INVESTIGATING : ExceptionStatus::OPEN);
                $exception->detected_at = $detected;
                $exception->reported_by = $operator->id;
                if ($resolved) {
                    $exception->resolved_at = $detected->copy()->addHours(mt_rand(6, 40));
                    $exception->resolved_by = $operator->id;
                    $exception->resolution_note = 'Cleared with the carrier; cargo released.';
                }
                $exception->save();

                [$lat, $lng] = $at(0.3);
                $event($type->value, $detected, $exception->description, $lat, $lng, 'En route', true);
                $notifications->notifyStakeholders($shipment, 'EXCEPTION', "Exception on {$shipment->shipment_number}: {$type->value}", "Severity {$severity->value}.", $operator);
            }

            $eta->apply($shipment);
            $audit->log($operator, 'shipment.created', $shipment, null, [], ['shipment_number' => $shipment->shipment_number]);

            if ($shipment->is_delayed && ! $shipment->status->isTerminal() && $shipment->delay_hours >= 12) {
                $notifications->notifyStakeholders($shipment, 'DELAY_ALERT', "Shipment {$shipment->shipment_number} delayed ({$shipment->delay_severity->value})", $eta->evaluate($shipment)['reason']);
            }
        }

        UserNotification::query()->whereRaw('id % 3 = 0')->update(['read_at' => $now]);

        Setting::put('delay_threshold_hours', config('cargotrace.delay.threshold_hours'));
        $audit->log($admin, 'settings.updated', 'Setting', null, [], ['delay_threshold_hours' => config('cargotrace.delay.threshold_hours')]);

        $this->command?->info('Demo data created. Login: admin@cargotrace.test / '.config('cargotrace.demo_password', 'password'));
    }

    private function user(string $name, string $email, UserRole $role, string $company): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'company' => $company, 'is_active' => true]);
        $user->password = (string) config('cargotrace.demo_password', 'password');
        $user->role = $role;
        $user->save();

        return $user;
    }
}
