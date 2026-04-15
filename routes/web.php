<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MainController;
use App\Http\Controllers\AuthController;

// Route::get('/', [MainController::class, 'index']);
// Route::post('/upload', [MainController::class, 'upload']);

// Authentication
Route::get('/auth/register', [AuthController::class, 'register'])->middleware('guest');
Route::post('/auth/register', [AuthController::class, 'registerstore']);

Route::get('/auth/login', [AuthController::class, 'login'])->name('login')->middleware('guest');
Route::post('/auth/login', [AuthController::class, 'loginstore']);

Route::post('/auth/logout', [AuthController::class, 'logout']);

// Main web
Route::get('/', [MainController::class, 'home'])->name('main.home')->middleware('auth');
