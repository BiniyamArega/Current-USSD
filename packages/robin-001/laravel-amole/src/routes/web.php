<?php

use \Illuminate\Support\Facades\Route;
use \Robin001\LaravelAmole\Controllers\AmoleController;

Route::get('/customer/{$customerId}',[AmoleController::class,'customer']);
