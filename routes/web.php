<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PidsController;

Route::get('/', [PidsController::class, 'index']);
Route::get('/api/routes', [PidsController::class, 'getRoutes']);
Route::post('/api/routes', [PidsController::class, 'store']);
Route::put('/api/routes/{route}', [PidsController::class, 'update']);
Route::delete('/api/routes/{route}', [PidsController::class, 'destroy']);
Route::post('/api/routes/{route}/set-active', [PidsController::class, 'setActive']);