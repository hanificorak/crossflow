<?php

return [
    // IP of the reverse proxy in front of the app, so that logs record visitors' real IP addresses.
    'proxies' => env('TRUSTED_PROXIES'),
];
