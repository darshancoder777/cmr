<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class MockServer
{
    public function profile(string $senderId): ?array
    {
        $response = $this->request()->get('/profile/'.rawurlencode($senderId));
        if (!$response->successful()) {
            return null;
        }
        $data = $response->json();
        return is_array($data) ? $data : null;
    }

    public function send(string $senderId, string $message): array
    {
        $response = $this->request()->post('/send', [
            'sender_id' => $senderId,
            'message' => $message,
        ]);
        if (!$response->successful()) {
            throw new RuntimeException('The messaging service rejected the reply (HTTP '.$response->status().').');
        }
        return $response->json() ?? [];
    }

    private function request()
    {
        $token = (string) config('services.mock_server.token');
        if ($token === '') {
            throw new RuntimeException('MOCK_SERVER_API_TOKEN is not configured.');
        }

        return Http::baseUrl(rtrim((string) config('services.mock_server.url'), '/'))
            ->withHeaders(['X-Api-Key' => $token, 'Accept' => 'application/json'])
            ->connectTimeout(5)
            ->timeout(15);
    }
}
