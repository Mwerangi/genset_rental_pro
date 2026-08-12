<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InstagramFeedService
{
    private const GRAPH_URL = 'https://graph.instagram.com';

    /**
     * Fetch the latest Instagram media, cached to avoid rate limits.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRecentMedia(): array
    {
        $token  = config('services.instagram.token');
        $userId = config('services.instagram.user_id');

        if (empty($token) || empty($userId)) {
            return [];
        }

        $minutes = (int) config('services.instagram.cache_minutes', 30);

        return Cache::remember('instagram.recent_media', now()->addMinutes($minutes), function () use ($token, $userId) {
            return $this->fetchFromApi($token, $userId);
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchFromApi(string $token, string $userId): array
    {
        $limit = (int) config('services.instagram.limit', 8);

        try {
            $response = Http::timeout(10)->get(self::GRAPH_URL . "/{$userId}/media", [
                'fields'       => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
                'access_token' => $token,
                'limit'        => $limit,
            ]);

            if ($response->failed()) {
                Log::warning('Instagram feed fetch failed', ['body' => $response->body()]);
                return [];
            }

            return collect($response->json('data', []))
                ->map(function (array $item) {
                    $image = $item['media_type'] === 'VIDEO'
                        ? ($item['thumbnail_url'] ?? null)
                        : ($item['media_url'] ?? null);

                    return [
                        'id'        => $item['id'] ?? null,
                        'caption'   => $item['caption'] ?? '',
                        'image'     => $image,
                        'permalink' => $item['permalink'] ?? null,
                        'type'      => $item['media_type'] ?? 'IMAGE',
                        'timestamp' => $item['timestamp'] ?? null,
                    ];
                })
                ->filter(fn ($item) => ! empty($item['image']) && ! empty($item['permalink']))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('Instagram feed fetch exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Clear the cached feed so it is re-fetched on next request.
     */
    public function forget(): void
    {
        Cache::forget('instagram.recent_media');
    }
}
