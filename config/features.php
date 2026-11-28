<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | When false, Advocate Suite skips 2FA challenges, enrollment prompts, and
    | chamber "require 2FA" policy. Set TWO_FACTOR_ENABLED=true to re-enable.
    |
    */

    'two_factor' => (bool) env('TWO_FACTOR_ENABLED', false),

];
