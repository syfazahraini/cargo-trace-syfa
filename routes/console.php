<?php

use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 | Re-evaluates the delay of every active shipment (not DELIVERED / CANCELLED) with the current rules and
 | settings, and raises notifications when a delay gets worse. Run hourly by the scheduler.
 */
Artisan::command('shipments:refresh-delays', function (ShipmentService $shipments) {
    $checked = 0;
    $delayed = 0;

    Shipment::query()
        ->whereNotIn('status', ['DELIVERED', 'CANCELLED'])
        ->with('origin')
        ->chunkById(100, function ($rows) use ($shipments, &$checked, &$delayed) {
            foreach ($rows as $shipment) {
                $result = $shipments->refreshDelay($shipment);
                $checked++;
                $delayed += $result['is_delayed'] ? 1 : 0;
            }
        });

    $this->info("Checked {$checked} active shipment(s); {$delayed} delayed.");
})->purpose('Re-evaluate delay and severity of all active shipments');

/*
 | The application starts clean (no demo data). The first administrator is created with this command:
 |   php artisan cargotrace:make-admin you@gmail.com
 | If the e-mail already has an account (e.g. you registered first) it is promoted to an active administrator.
 */
Artisan::command('cargotrace:make-admin {email} {--name=} {--password=}', function () {
    $email = strtolower(trim((string) $this->argument('email')));

    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Please give a valid e-mail address.');

        return 1;
    }

    $user = User::where('email', $email)->first();

    if ($user) {
        // --password also resets the password of an existing account
        $new = (string) $this->option('password');
        if ($new !== '' && strlen($new) < 8) {
            $this->error('The password must have at least 8 characters.');

            return 1;
        }

        $user->forceFill(['role' => UserRole::ADMIN, 'is_active' => true] + ($new !== '' ? ['password' => $new] : []))->save();
        $this->info("{$email} is now an active administrator.");

        return 0;
    }

    $password = (string) ($this->option('password') ?: $this->secret('Password for the new administrator (min. 8 characters)'));

    if (strlen($password) < 8) {
        $this->error('The password must have at least 8 characters.');

        return 1;
    }

    $user = new User(['name' => $this->option('name') ?: Str::before($email, '@'), 'email' => $email, 'password' => $password]);
    $user->role = UserRole::ADMIN;
    $user->is_active = true;
    $user->save();

    $this->info("Administrator {$email} created. You can log in now.");

    return 0;
})->purpose('Create an administrator account (or promote an existing account)');

Schedule::command('shipments:refresh-delays')->hourly()->withoutOverlapping();

// Used by docker/entrypoint.sh to seed demo data only into an empty database.
Artisan::command('cargotrace:user-count', function () {
    $this->line((string) User::count());
});
