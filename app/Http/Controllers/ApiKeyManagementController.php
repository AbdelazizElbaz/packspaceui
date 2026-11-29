<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiKeyManagementController extends Controller
{
    /**
     * Show API keys dashboard
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Only admins can manage API keys
        if ($user->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $keys = ApiKey::where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($key) {
                return [
                    'id' => $key->id,
                    'key' => substr($key->key, 0, 20) . '****' . substr($key->key, -4), // Masked
                    'full_key' => $key->key, // For display on creation only
                    'role' => $key->role,
                    'rate_limit_tier' => $key->rate_limit_tier,
                    'is_active' => $key->is_active,
                    'expires_at' => $key->expires_at,
                    'created_at' => $key->created_at,
                    'rotated_at' => $key->rotated_at,
                    'revoked_at' => $key->revoked_at,
                ];
            });

        return response()->json([
            'success' => true,
            'keys' => $keys,
        ]);
    }

    /**
     * Generate new API key
     */
    public function generate(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Check if user already has active key
        $existingKey = ApiKey::where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->where('expires_at', '>', now())
            ->first();

        if ($existingKey) {
            return response()->json([
                'error' => 'You already have an active API key',
                'existing_key' => $existingKey->id,
            ], 409);
        }

        // Generate new key
        $key = 'sk_' . $user->tenant_id . '_' . Str::random(32);

        $apiKey = ApiKey::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'key' => $key,
            'role' => $user->role,
            'rate_limit_tier' => $this->getRateLimitTier($user->role),
            'is_active' => true,
            'created_by_user_id' => $user->id,
            'expires_at' => now()->addMonth(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'API key generated successfully',
            'key' => [
                'id' => $apiKey->id,
                'key' => $apiKey->key,
                'role' => $apiKey->role,
                'expires_at' => $apiKey->expires_at,
                'rate_limit_tier' => $apiKey->rate_limit_tier,
            ],
            'warning' => 'Save this key somewhere safe. You won\'t be able to see it again.',
        ]);
    }

    /**
     * Rotate API key
     */
    public function rotate(Request $request, $keyId)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $oldKey = ApiKey::where('id', $keyId)
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$oldKey) {
            return response()->json(['error' => 'Key not found'], 404);
        }

        // Deactivate old key
        $oldKey->rotate();

        // Generate new key
        $newKey = 'sk_' . $user->tenant_id . '_' . Str::random(32);

        $apiKey = ApiKey::create([
            'tenant_id' => $user->tenant_id,
            'user_id' => $user->id,
            'key' => $newKey,
            'role' => $user->role,
            'rate_limit_tier' => $oldKey->rate_limit_tier,
            'is_active' => true,
            'created_by_user_id' => $user->id,
            'expires_at' => now()->addMonth(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'API key rotated successfully',
            'old_key_id' => $oldKey->id,
            'new_key' => [
                'id' => $apiKey->id,
                'key' => $apiKey->key,
                'expires_at' => $apiKey->expires_at,
            ],
        ]);
    }

    /**
     * Revoke API key
     */
    public function revoke(Request $request, $keyId)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $key = ApiKey::where('id', $keyId)
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$key) {
            return response()->json(['error' => 'Key not found'], 404);
        }

        $key->revoke();

        return response()->json([
            'success' => true,
            'message' => 'API key revoked successfully',
        ]);
    }

    /**
     * Get API key usage stats
     */
    public function stats(Request $request, $keyId)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $key = ApiKey::where('id', $keyId)
            ->where('tenant_id', $user->tenant_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$key) {
            return response()->json(['error' => 'Key not found'], 404);
        }

        // Get usage stats from cache
        $windowKey = "mcp_window_{$user->id}_" . date('Y-m-d-H');
        $requests = \Illuminate\Support\Facades\Cache::get($windowKey, 0);

        $rateLimitTier = $this->getRateLimitConfig($key->rate_limit_tier);

        return response()->json([
            'success' => true,
            'key_id' => $key->id,
            'rate_limit_tier' => $key->rate_limit_tier,
            'requests_this_hour' => $requests,
            'requests_limit' => $rateLimitTier['limit'],
            'requests_remaining' => max(0, $rateLimitTier['limit'] - $requests),
            'expires_at' => $key->expires_at,
        ]);
    }

    /**
     * Get onboarding guide
     */
    public function guide(Request $request)
    {
        $language = $request->query('lang', 'en');

        $guides = [
            'en' => [
                'title' => 'MCP Setup Guide',
                'steps' => [
                    [
                        'step' => 1,
                        'title' => 'Generate API Key',
                        'description' => 'Go to Settings → API Keys → Generate New Key',
                        'action' => 'Generate Key',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Copy Your Prompt',
                        'description' => 'Save the generated prompt somewhere safe',
                        'action' => 'Copy Prompt',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Setup Claude Desktop',
                        'description' => 'Settings → Developer → MCP Servers → Paste Prompt',
                        'action' => 'View Guide',
                    ],
                ],
            ],
            'fr' => [
                'title' => 'Guide Configuration MCP',
                'steps' => [
                    [
                        'step' => 1,
                        'title' => 'Générer Clé API',
                        'description' => 'Allez à Paramètres → Clés API → Générer Nouvelle Clé',
                        'action' => 'Générer Clé',
                    ],
                    [
                        'step' => 2,
                        'title' => 'Copier Votre Prompt',
                        'description' => 'Enregistrez le prompt généré quelque part de sûr',
                        'action' => 'Copier Prompt',
                    ],
                    [
                        'step' => 3,
                        'title' => 'Configurer Claude Desktop',
                        'description' => 'Paramètres → Développeur → Serveurs MCP → Coller Prompt',
                        'action' => 'Voir Guide',
                    ],
                ],
            ],
            'ar' => [
                'title' => 'دليل إعداد MCP',
                'steps' => [
                    [
                        'step' => 1,
                        'title' => 'توليد مفتاح API',
                        'description' => 'اذهب إلى الإعدادات → مفاتيح API → توليد مفتاح جديد',
                        'action' => 'توليد مفتاح',
                    ],
                    [
                        'step' => 2,
                        'title' => 'نسخ الموجه الخاص بك',
                        'description' => 'احفظ الموجه المُنشأ في مكان آمن',
                        'action' => 'نسخ الموجه',
                    ],
                    [
                        'step' => 3,
                        'title' => 'إعداد كلود Claude Desktop',
                        'description' => 'الإعدادات → المطور → خوادم MCP → الصق الموجه',
                        'action' => 'عرض الدليل',
                    ],
                ],
            ],
        ];

        return response()->json([
            'success' => true,
            'guide' => $guides[$language] ?? $guides['en'],
        ]);
    }

    /**
     * Helper to get rate limit tier
     */
    private function getRateLimitTier(string $role): string
    {
        return match($role) {
            'admin' => 'unlimited',
            'operator' => 'high',
            'sales' => 'medium',
            'reseller' => 'low',
            default => 'low'
        };
    }

    /**
     * Helper to get rate limit config
     */
    private function getRateLimitConfig(string $tier): array
    {
        return match($tier) {
            'unlimited' => ['limit' => 1000, 'name' => 'Unlimited'],
            'high' => ['limit' => 100, 'name' => 'High'],
            'medium' => ['limit' => 50, 'name' => 'Medium'],
            'low' => ['limit' => 20, 'name' => 'Low'],
            default => ['limit' => 10, 'name' => 'Basic'],
        };
    }
}
