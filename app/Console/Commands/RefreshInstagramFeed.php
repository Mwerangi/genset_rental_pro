<?php

namespace App\Console\Commands;

use App\Services\InstagramFeedService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RefreshInstagramFeed extends Command
{
    protected $signature = 'instagram:refresh {--token : Also refresh the long-lived access token}';

    protected $description = 'Refresh the cached Instagram feed and optionally renew the long-lived access token';

    public function handle(InstagramFeedService $instagram): int
    {
        if ($this->option('token')) {
            $this->refreshLongLivedToken();
        }

        // Warm the cache with fresh media.
        $instagram->forget();
        $count = count($instagram->getRecentMedia());

        $this->info("Instagram feed refreshed ({$count} post(s) cached).");

        return self::SUCCESS;
    }

    /**
     * Exchange the current long-lived token for a new 60-day token.
     * Instagram long-lived tokens can be refreshed once they are at least 24h old.
     */
    private function refreshLongLivedToken(): void
    {
        $token = config('services.instagram.token');

        if (empty($token)) {
            $this->warn('No INSTAGRAM_ACCESS_TOKEN configured; skipping token refresh.');
            return;
        }

        try {
            $response = Http::timeout(10)->get('https://graph.instagram.com/refresh_access_token', [
                'grant_type'   => 'ig_refresh_token',
                'access_token' => $token,
            ]);

            if ($response->failed()) {
                Log::warning('Instagram token refresh failed', ['body' => $response->body()]);
                $this->error('Token refresh failed. Check logs.');
                return;
            }

            $newToken = $response->json('access_token');
            $expires  = $response->json('expires_in');

            if ($newToken) {
                // Tokens should not be written to .env from code in production automatically;
                // surface the new token so an operator can store it securely.
                $this->info('New long-lived token obtained (expires in ~' . round($expires / 86400) . ' days).');
                $this->line('Update INSTAGRAM_ACCESS_TOKEN in your environment with the value below:');
                $this->line($newToken);
                Log::info('Instagram long-lived token refreshed', ['expires_in' => $expires]);
            }
        } catch (\Throwable $e) {
            Log::warning('Instagram token refresh exception', ['message' => $e->getMessage()]);
            $this->error('Token refresh error: ' . $e->getMessage());
        }
    }
}
