<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * By default the application starts clean (no demo users or shipments).
     * Create the first administrator with:  php artisan cargotrace:make-admin you@gmail.com
     *
     * Demo data (synthetic) can be loaded in two ways:
     *   php artisan db:seed --class=DemoSeeder
     *   SEED_DEMO=true in .env, then php artisan db:seed   (or php artisan migrate:fresh --seed)
     */
    public function run(): void
    {
        if (config('cargotrace.seed_demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
