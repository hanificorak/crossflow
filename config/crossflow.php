<?php

$name = env('APP_NAME', 'CrossFlow');
$shortName = env('APP_SHORT_NAME') ?: $name;
$logoText = env('LOGO_TEXT') ?: $shortName;
$crossBorder = env('CROSS_BORDER', true);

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
     * Enabled currencies as ISO 4217 codes, comma separated. The first one is
     * the default in forms. Amounts in different currencies are never added up.
     */
    'currencies' => env('CURRENCIES', 'USD,EUR'),

    /*
     * Two extra sections for money that crosses a border (e.g. a store abroad
     * that buys from and sells to its home country). Labels are free text.
     */
    'cross_border' => [
        'enabled' => ! in_array(is_string($crossBorder) ? strtolower($crossBorder) : $crossBorder, [false, '0', 'no', 'off'], true),
        'income_label' => env('CROSS_INCOME_LABEL') ?: null,
        'expense_label' => env('CROSS_EXPENSE_LABEL') ?: null,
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
