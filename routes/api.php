<?php

use App\Http\Controllers\Api\N8n\WebhookController;
use App\Http\Controllers\Api\N8n\PostController;
use App\Http\Controllers\Api\N8n\CampaignController;
use App\Http\Controllers\Api\N8n\ActionResultController;
use Illuminate\Support\Facades\Route;

// All N8N API routes — protected by n8n.token middleware
Route::middleware('n8n.token')->prefix('n8n')->group(function () {

    // N8N pushes inbound events
    Route::post('/webhook/post', [WebhookController::class, 'post']);
    Route::post('/webhook/comment', [WebhookController::class, 'comment']);
    Route::post('/webhook/reaction', [WebhookController::class, 'reaction']);
    Route::post('/webhook/mention', [WebhookController::class, 'mention']);
    Route::post('/mentions', [WebhookController::class, 'mentions']);

    // N8N reports results
    Route::post('/posts/stats', [PostController::class, 'updateStats']);
    Route::post('/posts/published', [PostController::class, 'markPublished']);
    Route::post('/posts/action-result', [PostController::class, 'actionResult']);
    Route::post('/actions/result', [ActionResultController::class, 'store']);
    Route::post('/campaigns', [CampaignController::class, 'store']);

    // N8N reads data
    Route::get('/posts/active', [PostController::class, 'activePostIds']);
});
