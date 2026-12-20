<?php

$name = env('APP_NAME', 'CrossFlow');
$shortName = env('APP_SHORT_NAME') ?: $name;
$logoText = env('LOGO_TEXT') ?: $shortName;
$crossBorder = env('CROSS_BORDER', true);

// A label for every language (CROSS_INCOME_LABEL), optionally overridden per language (CROSS_INCOME_LABEL_DE).
$labels = fn (string $name) => array_filter([
    '*' => env($name),
    'en' => env($name.'_EN'),
    'tr' => env($name.'_TR'),
    'de' => env($name.'_DE'),
]);

return [
    /*
     * Brand. The wordmark is rendered as text in Poppins Light; the app icon is
     * generated from a single letter on the lamp-light background.
     */
    'short_name' => $shortName,
    'logo' => [
        'text' => $logoText,
        'subtext' => env('LOGO_SUBTEXT') ?: null,
    ],
    'icon_letter' => mb_substr(env('ICON_LETTER') ?: $logoText, 0, 1),

    /*
     * Languages offered in the switcher, comma separated (en, tr, de). The default
     * language is APP_LOCALE; with a single language the switcher is hidden.
     */
    'locales' => env('APP_LOCALES', 'en,tr,de'),

    // Kept apart from app.locale, which changes to the picked language during a request.
    'default_locale' => env('APP_LOCALE', 'en'),

    /*
     * Enabled currencies as ISO 4217 codes, comma separated. The first one is
     * the default in forms. Amounts in different currencies are never added up.
     */
    'currencies' => env('CURRENCIES', 'USD,EUR'),

    /*
     * Two extra sections for money that crosses a border (e.g. a store abroad
     * that buys from and sells to its home country). Labels are free text; without
     * one the translated default name is used.
     */
    'cross_border' => [
        'enabled' => ! in_array(is_string($crossBorder) ? strtolower($crossBorder) : $crossBorder, [false, '0', 'no', 'off'], true),
        'income_label' => $labels('CROSS_INCOME_LABEL'),
        'expense_label' => $labels('CROSS_EXPENSE_LABEL'),
    ],

    // Asked before anything is deleted. When empty, deleting is turned off.
    'delete_password' => env('DELETE_PASSWORD'),

    // Created on first start when there are no users yet.
    'admin' => [
        'name' => env('ADMIN_NAME'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
