<?php

$demoPassword = env('DEMO_PASSWORD', 'password');

return [
    // Languages the UI can be switched to (see lang/ and the language switcher).
    // 10 languages (native names). Arabic is right-to-left.
    'locale_names' => [
        'en' => 'English', 'id' => 'Indonesia', 'zh' => '中文', 'ja' => '日本語', 'ko' => '한국어',
        'es' => 'Español', 'fr' => 'Français', 'de' => 'Deutsch', 'pt' => 'Português', 'ar' => 'العربية',
    ],
    'locales' => ['en', 'id', 'zh', 'ja', 'ko', 'es', 'fr', 'de', 'pt', 'ar'],
    'rtl_locales' => ['ar'],

    // Demo data. Off by default: the app starts clean (no demo users or shipments).
    // SEED_DEMO=true makes a plain `php artisan db:seed` also load the DemoSeeder (synthetic demo data).
    'seed_demo' => (bool) env('SEED_DEMO', false),

    // Demo accounts shown on the login page. Off by default.
    // Only turn it on after the DemoSeeder ran (SHOW_DEMO_ACCOUNTS=true). Password: DEMO_PASSWORD (default "password").
    'demo_password' => $demoPassword,
    'show_demo_accounts' => (bool) env('SHOW_DEMO_ACCOUNTS', false),
    'demo_accounts' => [
        'admin' => ['email' => 'admin@cargotrace.test', 'password' => $demoPassword],
        'operator' => ['email' => 'operator1@cargotrace.test', 'password' => $demoPassword],
        'customer' => ['email' => 'customer1@cargotrace.test', 'password' => $demoPassword],
    ],

    // Default delay rules (group scenario). They come from .env and are read-only inside the application.
    'delay' => [
        'low_max_hours' => (float) env('DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('DELAY_MEDIUM_MAX_HOURS', 24),
        'threshold_hours' => (float) env('DELAY_THRESHOLD_HOURS', 12),
        // When true, a shipment that is not delivered and is already past its expected arrival counts as
        // delayed even if nobody has added a tracking event (used by the hourly `shipments:refresh-delays`).
        'auto_overdue' => (bool) env('DELAY_AUTO_OVERDUE', false),
    ],

    // Advanced feature: also send every in-app notification by e-mail (MAIL_MAILER=log writes it to the log).
    'email_notifications' => (bool) env('NOTIFY_BY_EMAIL', false),
];
