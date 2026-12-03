<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Conversations\DeleteConversationController;
use App\Http\Controllers\Api\Conversations\GetConversationController;
use App\Http\Controllers\Api\Recommendations\ChatController;
use App\Http\Controllers\Api\Recommendations\ReindexController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/recommendations/health', HealthController::class);

Route::middleware('auth.jwt')->group(function (): void {
    Route::post('/recommendations/chat', ChatController::class)->middleware('throttle:chat');
    Route::get('/recommendations/conversations/{conversationId}', GetConversationController::class)->whereUuid('conversationId');
    Route::delete('/recommendations/conversations/{conversationId}', DeleteConversationController::class)->whereUuid('conversationId');
    Route::post('/recommendations/reindex', ReindexController::class)->middleware('auth.admin');
});
