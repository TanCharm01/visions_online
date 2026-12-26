<?php

return [

    /*
    | Proxies whose X-Forwarded-* headers are believed. Leave empty when visitors reach the
    | server directly (the school server), or anyone could fake their IP address. On Vercel
    | use "*": every request comes through its proxy, which overwrites those headers.
    */
    'proxies' => env('TRUSTED_PROXIES'),

];
