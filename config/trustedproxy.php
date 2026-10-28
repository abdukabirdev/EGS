<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | The addresses of the reverse proxies (load balancer, ngrok, Cloudflare)
    | in front of the application, comma-separated. Only these may set the
    | X-Forwarded-* headers, so visitors can't fake their IP address and get
    | around the form rate limits. Leave empty when PHP faces visitors directly;
    | Laravel Cloud and Forge are detected automatically.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
