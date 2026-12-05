<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\MockServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use MongoDB\BSON\Regex;

class WebhookController extends Controller
{
    public function receive(Request $request, MockServer $mockServer): JsonResponse
    {
        $expected = (string) config('services.webhook.token');
        $provided = (string) $request->header('X-Webhook-Token', '');
        if ($expected === '' || !hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthorized webhook.'], 401);
        }

        $payload = $request->all();
        $senderId = data_get($payload, 'sender_id')
            ?? data_get($payload, 'contact.sender_id')
            ?? data_get($payload, 'profile.sender_id');
        if (!is_string($senderId) || trim($senderId) === '' || strlen($senderId) > 160) {
            return response()->json(['error' => 'Webhook must include a valid sender_id.'], 422);
        }

        $text = data_get($payload, 'message');
        if (is_array($text)) {
            $text = $text['text'] ?? $text['content'] ?? $text['body'] ?? null;
        }
        $text = $text ?? data_get($payload, 'text') ?? data_get($payload, 'content');
        if (!is_string($text) || trim($text) === '' || mb_strlen($text) > 10000) {
            return response()->json(['error' => 'Webhook must include a non-empty message.'], 422);
        }
        $text = trim($text);
        $externalId = data_get($payload, 'message_id') ?? data_get($payload, 'id');
        if (is_scalar($externalId) && (string) $externalId !== '') {
            $duplicate = Message::query()->where('sender_id', $senderId)->where('external_id', (string) $externalId)->first();
            if ($duplicate) {
                return response()->json(['ok' => true, 'duplicate' => true]);
            }
        }

        $conversation = Conversation::query()->where('sender_id', $senderId)->first();
        $profile = [];
        if (!$conversation || empty($conversation->name)) {
            try {
                $profile = $mockServer->profile($senderId) ?? [];
            } catch (\Throwable $e) {
                Log::warning('Unable to fetch mock contact profile.', ['sender_id' => $senderId, 'error' => $e->getMessage()]);
            }
        }
        $name = $profile['name'] ?? data_get($payload, 'contact.name') ?? data_get($payload, 'name') ?? $conversation?->name ?? 'Unknown contact';
        $channel = strtolower((string) ($profile['channel'] ?? data_get($payload, 'channel') ?? $conversation?->channel ?? 'instagram'));
        if (!in_array($channel, ['instagram', 'facebook'], true)) {
            $channel = 'instagram';
        }
        $now = now();
        if (!$conversation) {
            $conversation = new Conversation(['sender_id' => $senderId, 'tags' => []]);
        }
        $conversation->fill([
            'name' => Str::limit(strip_tags((string) $name), 160, ''),
            'username' => isset($profile['username']) ? Str::limit(strip_tags((string) $profile['username']), 160, '') : ($conversation->username ?? null),
            'channel' => $channel,
            'profile_pic' => isset($profile['profile_pic']) ? (string) $profile['profile_pic'] : ($conversation->profile_pic ?? null),
            'followers' => isset($profile['followers']) ? (int) $profile['followers'] : ($conversation->followers ?? null),
            'following' => isset($profile['following']) ? (int) $profile['following'] : ($conversation->following ?? null),
            'bio' => isset($profile['bio']) ? Str::limit(strip_tags((string) $profile['bio']), 1000, '') : ($conversation->bio ?? null),
            'last_message' => Str::limit(strip_tags($text), 500, ''),
            'last_message_at' => $now,
        ])->save();

        Message::create([
            'sender_id' => $senderId,
            'direction' => 'inbound',
            'text' => $text,
            'external_id' => is_scalar($externalId) ? (string) $externalId : null,
            'sent_at' => $now,
            'raw' => $payload,
        ]);

        return response()->json(['ok' => true], 201);
    }
}
