<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use MongoDB\BSON\Regex;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $conversations = Conversation::query()->orderBy('last_message_at', 'desc')->get();
        if ($query !== '') {
            $regex = new Regex(preg_quote(mb_substr($query, 0, 100), '/'), 'i');
            $matchingIds = Message::query()->where('text', 'regex', $regex)->pluck('sender_id')->all();
            $conversations = $conversations->filter(function (Conversation $conversation) use ($query, $matchingIds): bool {
                $haystack = implode(' ', [(string) $conversation->name, (string) $conversation->username, (string) $conversation->last_message]);
                return mb_stripos($haystack, $query) !== false || in_array($conversation->sender_id, $matchingIds, true);
            })->values();
        }
        $limit = min(max((int) $request->query('limit', 100), 1), 200);
        return response()->json(['data' => $conversations->take($limit)->map(fn (Conversation $c) => $this->summary($c))->values()]);
    }

    public function show(string $senderId): JsonResponse
    {
        $conversation = Conversation::query()->where('sender_id', $senderId)->first();
        if (!$conversation) {
            return response()->json(['error' => 'Conversation not found.'], 404);
        }
        $messages = Message::query()->where('sender_id', $senderId)->orderBy('sent_at', 'asc')->get()
            ->map(fn (Message $message) => [
                'id' => (string) $message->getKey(),
                'direction' => $message->direction,
                'text' => $message->text,
                'sent_at' => $message->sent_at,
            ])->values();
        return response()->json(['data' => $this->summary($conversation), 'messages' => $messages]);
    }

    public function addTag(Request $request, string $senderId): JsonResponse
    {
        $data = $request->validate(['tag' => ['required', 'string', 'min:1', 'max:32', 'regex:/^[\pL\pN _-]+$/u']]);
        $conversation = Conversation::query()->where('sender_id', $senderId)->first();
        if (!$conversation) return response()->json(['error' => 'Conversation not found.'], 404);
        $tags = array_values(array_unique(array_merge((array) $conversation->tags, [trim($data['tag'])])));
        $conversation->tags = $tags;
        $conversation->save();
        return response()->json(['tags' => $tags]);
    }

    public function removeTag(Request $request, string $senderId): JsonResponse
    {
        $data = $request->validate(['tag' => ['required', 'string', 'min:1', 'max:32']]);
        $conversation = Conversation::query()->where('sender_id', $senderId)->first();
        if (!$conversation) return response()->json(['error' => 'Conversation not found.'], 404);
        $conversation->tags = array_values(array_filter((array) $conversation->tags, fn ($tag) => $tag !== $data['tag']));
        $conversation->save();
        return response()->json(['tags' => $conversation->tags]);
    }

    private function summary(Conversation $conversation): array
    {
        return [
            'sender_id' => $conversation->sender_id,
            'name' => $conversation->name,
            'username' => $conversation->username,
            'channel' => $conversation->channel,
            'profile_pic' => $conversation->profile_pic,
            'followers' => $conversation->followers,
            'following' => $conversation->following,
            'bio' => $conversation->bio,
            'last_message' => $conversation->last_message,
            'last_message_at' => $conversation->last_message_at,
            'tags' => $conversation->tags ?? [],
        ];
    }
}
