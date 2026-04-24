<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'Losode Vendor Inventory API is running.',
        'docs' => url('/docs'),
        'frontend' => env('FRONTEND_URL', 'http://localhost:5173'),
        'mailpit' => 'http://localhost:8025',
    ]);
});

Route::get('/docs', function () {
    return view('docs.swagger');
});
