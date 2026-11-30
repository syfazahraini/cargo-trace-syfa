<?php

return [
    // Languages the UI can be switched to (see lang/ and the language switcher).
    // 10 languages (native names). Arabic is right-to-left.
    'locale_names' => [
        'en' => 'English', 'id' => 'Indonesia', 'zh' => '中文', 'ja' => '日本語', 'ko' => '한국어',
        'es' => 'Español', 'fr' => 'Français', 'de' => 'Deutsch', 'pt' => 'Português', 'ar' => 'العربية',
    ],
    'locales' => ['en', 'id', 'zh', 'ja', 'ko', 'es', 'fr', 'de', 'pt', 'ar'],
    'rtl_locales' => ['ar'],

    // Demo accounts shown on the login page. Off by default: the app starts without any demo data.
    // Only turn it on after `php artisan db:seed --class=DemoSeeder` (SHOW_DEMO_ACCOUNTS=true).
    'show_demo_accounts' => (bool) env('SHOW_DEMO_ACCOUNTS', false),
    'demo_accounts' => [
        'admin' => ['email' => 'admin@cargotrace.test', 'password' => 'password'],
        'operator' => ['email' => 'operator1@cargotrace.test', 'password' => 'password'],
        'customer' => ['email' => 'customer1@cargotrace.test', 'password' => 'password'],
    ],

    // Default delay rules. Admins can override them in the settings table (Admin > Settings).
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
