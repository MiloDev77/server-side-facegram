<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiAuthController;
use App\Http\Controllers\ApiMainController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    // Logout
    Route::post('/v1/auth/logout', [ApiAuthController::class, 'logout']);

    // Post
    Route::post('/v1/posts', [ApiMainController::class, 'poststore']);
    Route::get('/v1/posts', [ApiMainController::class, 'postshow']);
    Route::delete('/v1/posts/{post}', [ApiMainController::class, 'postdelete']);

    // Follow 
    Route::post('/v1/users/{username}/follow', [ApiMainController::class, 'follow']);
    Route::delete('/v1/users/{username}/unfollow', [ApiMainController::class, 'unfollow']);
    Route::put('/v1/users/{username}/accept', [ApiMainController::class, 'accept']);
    Route::get('/v1/following', [ApiMainController::class, 'getFollowingAuth']);
    Route::get('/v1/follower', [ApiMainController::class, 'getFollowerAuth']);
    Route::get('/v1/users/{username}/following', [ApiMainController::class, 'getFollowingUser']);
    Route::get('/v1/users/{username}/follower', [ApiMainController::class, 'getFollowerUser']);

    // Get User
    Route::get('/v1/users', [ApiMainController::class, 'getalluser']);
    Route::get('/v1/users/{username}', [ApiMainController::class, 'getdetailuser']);
});

// Auth
Route::post('/v1/auth/register', [ApiAuthController::class, 'register']);
Route::post('/v1/auth/login', [ApiAuthController::class, 'login']);
// Route::post('/v1/auth/logout', [ApiAuthController::class, 'logout'])->middleware('auth:sanctum');

// Post
// Route::post('/v1/posts', [ApiMainController::class, 'poststore'])->middleware('auth:sanctum');
// Route::get('/v1/posts', [ApiMainController::class, 'postshow'])->middleware('auth:sanctum');
// Route::delete('/v1/posts/{post}', [ApiMainController::class, 'postdelete'])->middleware('auth:sanctum');
