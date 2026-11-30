<?php

use App\Support\FrontendUrl;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Browser UI = Next.js only (resources/frontend)
|--------------------------------------------------------------------------
| Laravel serves the API + Sanctum. All HTML routes redirect to FRONTEND_URL.
*/

Route::get('/', function () {
    return redirect()->away(
        auth()->check() ? FrontendUrl::dashboard() : FrontendUrl::login()
    );
});

Route::get('/login', fn () => redirect()->away(FrontendUrl::login()))->name('login');
Route::get('/dashboard', fn () => redirect()->away(FrontendUrl::dashboard()))->name('dashboard');

Route::fallback(function () {
    $path = ltrim(request()->path(), '/');

    if ($path === '' || str_starts_with($path, 'sanctum') || $path === 'up') {
        abort(404);
    }

    return redirect()->away(FrontendUrl::base().'/'.$path);
});
