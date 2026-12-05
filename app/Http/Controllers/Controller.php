<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\MockServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class MessageController extends Controller
{
    public function send(Request $request, string $senderId, MockServer $mockServer): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:1', 'max:5000']]);
        $conversation = Conversation::query()->where('sender_id', $senderId)->first();
        if (!$conversation) {
            return response()->json(['error' => 'Conversation not found.'], 404);
        }
        $text = trim(strip_tags($data['message']));
        if ($text === '') return response()->json(['error' => 'Reply cannot be empty.'], 422);

        try {
            $result = $mockServer->send($senderId, $text);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['error' => 'Could not send reply to the messaging service. Check server configuration and try again.'], 502);
        }

        $now = now();
        $message = Message::create([
            'sender_id' => $senderId,
            'direction' => 'outbound',
            'text' => $text,
            'external_id' => isset($result['message_id']) ? (string) $result['message_id'] : null,
            'sent_at' => $now,
        ]);
        $conversation->last_message = Str::limit($text, 500, '');
        $conversation->last_message_at = $now;
        $conversation->save();

        return response()->json(['data' => [
            'id' => (string) $message->getKey(),
            'sender_id' => $senderId,
            'direction' => 'outbound',
            'text' => $text,
            'sent_at' => $now,
        ]], 201);
    }
}
