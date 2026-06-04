<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SlidesController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/validate', [AuthController::class, 'validateToken']);

Route::get('/auth/sso', function (\Illuminate\Http\Request $request) {
    $token = $request->query('token');
    if (!$token) {
        return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login');
    }
    $jwt = app(\App\Services\JwtService::class);
    $payload = $jwt->validateToken($token);
    if (!$payload) {
        return redirect(env('FRONTEND_URL', 'http://localhost:5173') . '/login');
    }
    $cookie = cookie(
        config('jwt.cookie', 'super_agent_token'),
        $token,
        120,
        '/',
        null,
        (bool) env('JWT_SECURE_COOKIE', false),
        true,
        false,
        'strict'
    );
    $frontendUrl = env('FRONTEND_URL', 'http://localhost:5175');
    $redirectTo = $request->query('redirect', '');
    $callbackUrl = $frontendUrl . '/auth/callback?token=' . $token;
    if ($redirectTo) {
        $callbackUrl .= '&redirect=' . urlencode($redirectTo);
    }
    return redirect($callbackUrl)
        ->withCookie($cookie);
});

Route::middleware('jwt.auth','tenant')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::post('/generate', [SlidesController::class, 'generateSlides']);
    Route::post('/outline', [SlidesController::class, 'generateOutline']);
    Route::post('/refine', [SlidesController::class, 'refineDeck']);
    Route::post('/refine-slide', [SlidesController::class, 'refineSlide']);
    Route::post('/guide-questions', [SlidesController::class, 'generateGuideQuestions']);
    Route::post('/research', [SlidesController::class, 'webResearch']);
});
