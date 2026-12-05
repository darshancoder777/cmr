<?php

use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1')->group(function (): void {
    Route::post('/webhook', [WebhookController::class, 'receive']);
    Route::get('/conversations', [ConversationController::class, 'index']);
    Route::get('/conversations/{senderId}', [ConversationController::class, 'show']);
    Route::post('/conversations/{senderId}/messages', [MessageController::class, 'send']);
    Route::post('/conversations/{senderId}/tags', [ConversationController::class, 'addTag']);
    Route::delete('/conversations/{senderId}/tags', [ConversationController::class, 'removeTag']);
});
