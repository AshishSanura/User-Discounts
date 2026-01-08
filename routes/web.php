<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DiscountTestController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test-discount', [DiscountTestController::class, 'testEvents']);