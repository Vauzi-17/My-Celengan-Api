<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TargetController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::get('/me', [AuthController::class, 'me']);

Route::get('/transactions', [TransactionController::class, 'index']);
Route::post('/transactions/bulk', [TransactionController::class, 'bulkStore']);
Route::post('/transactions', [TransactionController::class, 'store']);
Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy']);

Route::get('/targets', [TargetController::class, 'index']);
Route::post('/targets', [TargetController::class, 'store']);
Route::get('/targets/{target}', [TargetController::class, 'show']);
Route::put('/targets/{target}', [TargetController::class, 'update']);
Route::delete('/targets/{target}', [TargetController::class, 'destroy']);
Route::get('/targets/{target}/entries', [TargetController::class, 'entries']);
Route::get('/targets/{target}/history', [TargetController::class, 'history']);
Route::post('/targets/{target}/entries', [TargetController::class, 'storeEntry']);

Route::put('/profile', [ProfileController::class, 'update']);
Route::put('/change-password', [ProfileController::class, 'changePassword']);

