<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Daftar IP atau rentang CIDR proxy yang dipercaya (misal: Cloudflare/Hostinger),
    | atau '*' untuk mempercayai proxy di depan aplikasi. Kosongkan jika tidak di balik proxy.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
