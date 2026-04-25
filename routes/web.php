<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Facebook\PostController;
use App\Http\Controllers\Facebook\CommentController;
use App\Http\Controllers\Facebook\MentionController;
use App\Http\Controllers\Facebook\CampaignController;
use App\Http\Controllers\Clients\ClientController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// ── Auth Routes ──
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware('guest');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ── All Dashboard Routes (auth required) ──
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── Facebook Posts ──
    Route::middleware('feature:facebook_publish')->group(function () {
        Route::get('/facebook/posts/create', [PostController::class, 'create'])->name('facebook.posts.create');
        Route::post('/facebook/posts', [PostController::class, 'store'])->name('facebook.posts.store');
        Route::post('/facebook/posts/{post}/edit', [PostController::class, 'update'])->name('facebook.posts.update');
        Route::delete('/facebook/posts/{post}', [PostController::class, 'destroy'])->name('facebook.posts.destroy');
    });

    Route::middleware('feature:facebook_feed')->group(function () {
        Route::get('/facebook/posts', [PostController::class, 'index'])->name('facebook.posts.index');
        Route::get('/facebook/posts/{post}', [PostController::class, 'show'])->name('facebook.posts.show');
    });

    Route::middleware('feature:facebook_stats')->group(function () {
        Route::post('/facebook/posts/refresh-stats', [PostController::class, 'refreshStats'])->name('facebook.posts.refresh-stats');
    });

    // ── Facebook Comments ──
    Route::middleware('feature:facebook_comments')->group(function () {
        Route::post('/facebook/comments/{comment}/reply', [CommentController::class, 'reply'])->name('facebook.comments.reply');
        Route::post('/facebook/comments/bulk-reply', [CommentController::class, 'bulkReply'])->name('facebook.comments.bulk-reply');
        Route::post('/facebook/comments/{comment}/react', [CommentController::class, 'react'])->name('facebook.comments.react');
        Route::delete('/facebook/comments/{comment}', [CommentController::class, 'destroy'])->name('facebook.comments.destroy');
    });

    // ── Facebook Mentions ──
    Route::middleware('feature:facebook_mentions')->group(function () {
        Route::get('/facebook/mentions', [MentionController::class, 'index'])->name('facebook.mentions.index');
        Route::post('/facebook/mentions/{mention}/read', [MentionController::class, 'markRead'])->name('facebook.mentions.read');
    });

    // ── Facebook Campaigns ──
    Route::middleware('feature:facebook_campaigns')->group(function () {
        Route::get('/facebook/campaigns', [CampaignController::class, 'index'])->name('facebook.campaigns.index');
        Route::get('/facebook/campaigns/{campaign}', [CampaignController::class, 'show'])->name('facebook.campaigns.show');
    });

    // ── Clients ──
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::post('/clients/{client}/notes', [ClientController::class, 'updateNotes'])->name('clients.notes');
    Route::post('/clients/{client}/tags', [ClientController::class, 'updateTags'])->name('clients.tags');
    Route::post('/clients/{client}/block', [ClientController::class, 'toggleBlock'])->name('clients.block');

    // ── Settings ──
    Route::get('/settings/features', [SettingsController::class, 'features'])->name('settings.features');
    Route::post('/settings/features/{feature}/toggle', [SettingsController::class, 'toggleFeature'])->name('settings.features.toggle');
});
