<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Domain & Path Separation
    |--------------------------------------------------------------------------
    |
    | When PORTAL_DOMAIN is configured (e.g. "adminops.localhost" locally or
    | "adminops.yourdomain.com" on Hostinger), the Staff Portal is isolated
    | onto that dedicated host and public participant routes are isolated onto
    | PUBLIC_DOMAIN (falling back to APP_URL's host).
    |
    | When PORTAL_DOMAIN is empty, both run on the same host and the Staff
    | Portal is mounted under PORTAL_PREFIX (default: "portal").
    |
    */

    'public_domain' => filled(env('PUBLIC_DOMAIN')) ? trim((string) env('PUBLIC_DOMAIN')) : null,

    'domain' => filled(env('PORTAL_DOMAIN')) ? trim((string) env('PORTAL_DOMAIN')) : null,

    'prefix' => trim((string) env('PORTAL_PREFIX', filled(env('PORTAL_DOMAIN')) ? '' : 'portal'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Staff Login Public Link Visibility
    |--------------------------------------------------------------------------
    |
    | Controls whether the Staff Portal login page displays a one-way link
    | back to the public participant registration website.
    |
    */

    'show_back_to_public_link' => filter_var(env('PORTAL_SHOW_PUBLIC_LINK', true), FILTER_VALIDATE_BOOLEAN),

];
