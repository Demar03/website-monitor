<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\WebsiteController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Public API routes (no authentication required per assessment requirements)
Route::apiResource('clients', ClientController::class);
Route::apiResource('websites', WebsiteController::class);

// Custom routes
Route::get('clients/{client}/websites', [ClientController::class, 'websites']);
Route::post('websites/{website}/test', [WebsiteController::class, 'test']);
