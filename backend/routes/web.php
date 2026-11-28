<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'Advocate Suite API',
        'status' => 'ok',
        'health' => url('/api/v1/health'),
        'frontend' => env('FRONTEND_URL', 'http://localhost:3000'),
        'note' => 'Open the Next.js frontend for the application UI. This origin serves the JSON API only.',
    ]);
});
