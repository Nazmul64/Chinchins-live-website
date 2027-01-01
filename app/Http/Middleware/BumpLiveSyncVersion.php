<?php

namespace App\Http\Middleware;

use App\Services\LiveSyncService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BumpLiveSyncVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only bump sync versions on state-changing HTTP methods
        if (!in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        // Only bump on successful / redirect responses
        $status = $response->getStatusCode();
        if ($status >= 400) {
            return $response;
        }

        $path = strtolower(trim($request->path(), '/'));
        $domains = $this->resolveDomains($path);

        if (!empty($domains)) {
            try {
                LiveSyncService::bump($domains);
            } catch (\Throwable $e) {
                // Never break the actual request if cache bump fails
            }
        }

        return $response;
    }

    private function resolveDomains(string $path): array
    {
        $domains = [];

        if (str_contains($path, 'customer-profile-icon')) {
            $domains[] = 'profile_ui';
        }
        if (str_contains($path, 'coin-package') || str_contains($path, 'coin-plan')) {
            $domains[] = 'coin_packages';
            $domains[] = 'wallet';
        }
        if (str_contains($path, 'app-language') || str_contains($path, 'language')) {
            $domains[] = 'languages';
            $domains[] = 'global';
        }
        if (str_contains($path, 'countr')) {
            $domains[] = 'countries';
            $domains[] = 'global';
        }
        if (str_contains($path, 'currenc')) {
            $domains[] = 'currencies';
            $domains[] = 'global';
        }
        if (str_contains($path, 'reaction') || str_contains($path, 'suggested-message')) {
            $domains[] = 'reactions';
            $domains[] = 'global';
        }
        if (str_contains($path, 'store') || str_contains($path, 'theme')) {
            $domains[] = 'themes';
            $domains[] = 'store';
            $domains[] = 'app_config';
            $domains[] = 'global';
        }
        if (str_contains($path, 'report')) {
            $domains[] = 'reports';
        }
        if (str_contains($path, 'gift-ticker') || str_contains($path, 'live-gift')) {
            $domains[] = 'gift_ticker';
        }
        if (str_contains($path, 'gift')) {
            $domains[] = 'gifts';
            if (str_contains($path, 'send')) {
                $domains[] = 'wallet';
            }
        }
        if (str_contains($path, 'payment-method') || str_contains($path, 'payment-gateway')) {
            $domains[] = 'payment_methods';
        }
        if (str_contains($path, 'svip')) {
            $domains[] = 'svip';
        }
        if (str_contains($path, 'leaderboard') || str_contains($path, 'rank')) {
            $domains[] = 'leaderboard';
            $domains[] = 'badges';
        }
        if (str_contains($path, 'badge') || str_contains($path, 'frame') || str_contains($path, 'level')) {
            $domains[] = 'badges';
        }
        if (
            str_contains($path, 'game') ||
            str_contains($path, 'ludo') ||
            str_contains($path, 'carrom') ||
            str_contains($path, 'pool') ||
            str_contains($path, '8ball') ||
            str_contains($path, 'uno') ||
            str_contains($path, 'domino') ||
            str_contains($path, 'chess') ||
            str_contains($path, 'snakes') ||
            str_contains($path, 'tictactoe') ||
            str_contains($path, 'racing')
        ) {
            $domains[] = 'games';
        }
        if (str_contains($path, 'host') || str_contains($path, 'live-chat-user')) {
            $domains[] = 'hosts';
        }
        if (str_contains($path, 'reseller') || str_contains($path, 'coin-seller') || str_contains($path, 'seller')) {
            $domains[] = 'resellers';
            $domains[] = 'wallet';
            $domains[] = 'hosts';
        }
        if (str_contains($path, 'bag')) {
            $domains[] = 'bag_items';
            $domains[] = 'my_bag';
        }
        if (str_contains($path, 'vip-card') || str_contains($path, 'spend-less')) {
            $domains[] = 'vip_cards';
        }
        if (str_contains($path, 'reward') || str_contains($path, 'daily-claim')) {
            $domains[] = 'rewards';
            $domains[] = 'daily_rewards';
        }
        if (
            str_contains($path, 'deposit') ||
            str_contains($path, 'withdraw') ||
            str_contains($path, 'kyc') ||
            str_contains($path, 'admin/users') ||
            str_contains($path, 'adjust-coins') ||
            str_contains($path, 'adjust-level')
        ) {
            $domains[] = 'wallet';
            $domains[] = 'hosts';
        }

        // Catch-all for any other admin mutation
        if (empty($domains) && str_starts_with($path, 'admin/')) {
            $domains[] = 'global';
        }

        return array_values(array_unique($domains));
    }
}
