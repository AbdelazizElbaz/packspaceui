<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class MCPRateLimiter
{
    // Rate limits per role (requests per hour)
    private $rateLimits = [
        'admin' => 100,
        'operator' => 50,
        'sales' => 30,
        'reseller' => 20,
    ];

    // Per-endpoint soft limits (graceful degradation)
    private $endpointLimits = [
        'orders.list' => 10,
        'orders.show' => 5,
        'reports.generate' => 3,
        'clients.list' => 10,
        'clients.show' => 5,
        'products.list' => 10,
        'inventory.check' => 5,
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $apiKey = $this->extractApiKey($request);
        $cacheKey = $this->getCacheKey($user->id, $apiKey);
        $endpointKey = $this->getEndpointKey($user->id, $request->path());

        // Get rate limit for this user's role
        $limit = $this->rateLimits[$user->role] ?? 10;

        // Check sliding window rate limit
        $windowKey = $this->getWindowKey($user->id);
        $requests = $this->getRequestsInWindow($windowKey);

        if ($requests >= $limit) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'limit' => $limit,
                'requests_used' => $requests,
                'reset_at' => $this->getResetTime($windowKey),
                'code' => 'RATE_LIMIT_EXCEEDED'
            ], 429);
        }

        // Check endpoint-specific limit
        if (isset($this->endpointLimits[$request->path()])) {
            $endpointLimit = $this->endpointLimits[$request->path()];
            $endpointRequests = Cache::get($endpointKey, 0);

            if ($endpointRequests >= $endpointLimit) {
                // Soft limit - warn but don't block
                $response = $next($request);
                $response->header('X-RateLimit-Warning', 'Endpoint limit approaching');
                return $response;
            }

            Cache::put($endpointKey, $endpointRequests + 1, 3600); // 1 hour
        }

        // Increment request count
        $this->recordRequest($windowKey, $user->id);

        $response = $next($request);

        // Add rate limit headers to response
        return $response
            ->header('X-RateLimit-Limit', $limit)
            ->header('X-RateLimit-Remaining', max(0, $limit - $requests - 1))
            ->header('X-RateLimit-Reset', $this->getResetTime($windowKey));
    }

    private function getCacheKey($userId, $apiKey = null)
    {
        return "mcp_rate_limit_{$userId}";
    }

    private function getWindowKey($userId)
    {
        $hour = date('Y-m-d-H');
        return "mcp_window_{$userId}_{$hour}";
    }

    private function getEndpointKey($userId, $path)
    {
        $hour = date('Y-m-d-H');
        return "mcp_endpoint_{$userId}_{$path}_{$hour}";
    }

    private function getRequestsInWindow($windowKey)
    {
        return Cache::get($windowKey, 0);
    }

    private function recordRequest($windowKey, $userId)
    {
        $current = Cache::get($windowKey, 0);

        // Store in Redis with 1 hour expiration
        Cache::put($windowKey, $current + 1, 3600);

        // Also store in audit log
        $this->logRequest($userId, $windowKey);
    }

    private function getResetTime($windowKey)
    {
        // Extract hour from key and calculate next hour
        $parts = explode('_', $windowKey);
        $hour = end($parts);

        return strtotime($hour . ':59:59');
    }

    private function extractApiKey(Request $request)
    {
        $auth = $request->header('Authorization', '');
        if (strpos($auth, 'Bearer ') === 0) {
            return substr($auth, 7);
        }
        return $request->query('api_key');
    }

    private function logRequest($userId, $windowKey)
    {
        // Store audit log
        try {
            Cache::put("mcp_audit_{$userId}_" . time(), [
                'user_id' => $userId,
                'timestamp' => now(),
                'window_key' => $windowKey,
            ], 86400); // 24 hours
        } catch (\Exception $e) {
            // Silent fail - don't block requests if logging fails
        }
    }
}
