<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\DirectionController;
use App\Http\Controllers\QuestController;
use App\Http\Controllers\VowController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\AchievementController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login',    [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);

    // Onboarding
    Route::post('/onboarding/complete', [AuthController::class, 'completeOnboarding']);

    // Character
    Route::get('/character',        [CharacterController::class, 'show']);
    Route::get('/character/aspects', [CharacterController::class, 'aspects']);

    // Directions
    Route::get('/directions',          [DirectionController::class, 'index']);
    Route::get('/directions/my',       [DirectionController::class, 'my']);
    Route::post('/directions',         [DirectionController::class, 'store']);
    Route::patch('/directions/{id}/toggle', [DirectionController::class, 'toggle']);

    // Quests
    Route::get('/quests/active',        [QuestController::class, 'active']);
    Route::post('/quests/generate',     [QuestController::class, 'generate']);
    Route::post('/quests/{id}/complete', [QuestController::class, 'complete']);
    Route::post('/quests/{id}/reroll',   [QuestController::class, 'reroll']);

    // Vows
    Route::get('/vows',                   [VowController::class, 'index']);
    Route::post('/vows',                  [VowController::class, 'store']);
    Route::get('/vows/{id}',              [VowController::class, 'show']);
    Route::post('/vows/{id}/checkin',     [VowController::class, 'checkin']);
    Route::post('/vows/{id}/abandon',     [VowController::class, 'abandon']);
    Route::get('/vows/{id}/circle',       [VowController::class, 'circleMembers']);

    // Circle
    Route::get('/circle',                        [CircleController::class, 'show']);
    Route::post('/circle',                       [CircleController::class, 'create']);
    Route::post('/circle/join',                  [CircleController::class, 'join']);
    Route::get('/circle/quests',                 [CircleController::class, 'quests']);
    Route::post('/circle/quests/{id}/join',      [CircleController::class, 'joinQuest']);
    Route::post('/circle/quests/{id}/complete',  [CircleController::class, 'completeQuest']);
    Route::get('/circle/activity',               [CircleController::class, 'activity']);

    // Achievements
    Route::get('/achievements',         [AchievementController::class, 'index']);
    Route::get('/achievements/unlocked', [AchievementController::class, 'unlocked']);

    // Shop
    Route::get('/shop/items',       [ShopController::class, 'items']);
    Route::post('/shop/purchase',   [ShopController::class, 'purchase']);
});
