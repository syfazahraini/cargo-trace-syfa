<?php

namespace App\Services;

/**
 * Delay rules. They follow the system configuration (config/cargotrace.php, values from .env) and cannot be changed
 * from the application: nobody can edit them in the UI. To adapt them to a group scenario change the .env values
 * (DELAY_LOW_MAX_HOURS, DELAY_MEDIUM_MAX_HOURS, DELAY_THRESHOLD_HOURS, DELAY_AUTO_OVERDUE) and run `php artisan config:clear`.
 */
class DelaySettings
{
    /** @return array{low_max: float, medium_max: float, threshold: float, auto_overdue: bool} */
    public function get(): array
    {
        return [
            'low_max' => (float) config('cargotrace.delay.low_max_hours'),
            'medium_max' => (float) config('cargotrace.delay.medium_max_hours'),
            'threshold' => (float) config('cargotrace.delay.threshold_hours'),
            'auto_overdue' => (bool) config('cargotrace.delay.auto_overdue'),
        ];
    }
}
