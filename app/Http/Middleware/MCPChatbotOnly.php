<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MCPChatbotOnly
{
    public function handle(Request $request, Closure $next)
    {
        // Check if this is a chatbot (Claude, ChatGPT, Gemini, etc.)
        // Block autonomous agents

        $userAgent = $request->header('User-Agent', '');
        $origin = $request->header('Origin', '');
        $referer = $request->header('Referer', '');

        // ALLOW: Known chatbot platforms
        $chatbotPatterns = [
            'Claude',
            'ChatGPT',
            'GPT-4',
            'Gemini',
            'google',
            'openai',
            'anthropic'
        ];

        // BLOCK: Known agent frameworks
        $agentPatterns = [
            'AutoGPT',
            'BabyAGI',
            'AgentGPT',
            'SuperAGI',
            'Zapier',
            'Make',
            'n8n',
            'Workflow',
            'Automation'
        ];

        // Check User-Agent
        foreach ($agentPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) {
                return response()->json([
                    'error' => 'Autonomous agents are not allowed. Only interactive chatbots (Claude, ChatGPT, Gemini) are permitted.',
                    'code' => 'AGENT_DENIED'
                ], 403);
            }
        }

        // Check if it's a known chatbot
        $isKnownChatbot = false;
        foreach ($chatbotPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false ||
                stripos($origin, $pattern) !== false ||
                stripos($referer, $pattern) !== false) {
                $isKnownChatbot = true;
                break;
            }
        }

        // Check Origin header (must be from chatbot platform)
        $validOrigins = [
            'claude.ai',
            'chat.openai.com',
            'gemini.google.com',
            'firstpaper.printios.ma', // Allow admin dashboard for testing
        ];

        $isValidOrigin = false;
        if ($origin) {
            foreach ($validOrigins as $validOrigin) {
                if (stripos($origin, $validOrigin) !== false) {
                    $isValidOrigin = true;
                    break;
                }
            }
        }

        // If not a known chatbot and no valid origin, check request patterns
        if (!$isKnownChatbot && !$isValidOrigin) {
            // Check for agent-like behavior patterns
            if ($this->isAgentBehavior($request)) {
                return response()->json([
                    'error' => 'Automated agent behavior detected. Only interactive chatbot sessions are allowed.',
                    'code' => 'AGENT_BEHAVIOR_DETECTED'
                ], 403);
            }
        }

        // Additional security: Check API key type
        $apiKey = $this->extractApiKey($request);
        if ($apiKey && !$this->isValidMCPKey($apiKey)) {
            return response()->json([
                'error' => 'Invalid MCP API key',
                'code' => 'INVALID_KEY'
            ], 401);
        }

        return $next($request);
    }

    private function isAgentBehavior(Request $request)
    {
        // Pattern 1: Too many requests in short time
        $cacheKey = 'mcp_requests_' . $request->ip();
        $requestCount = cache()->get($cacheKey, 0);

        if ($requestCount > 10) {
            cache()->put($cacheKey, $requestCount + 1, 60); // 1 minute window
            return true;
        }
        cache()->put($cacheKey, $requestCount + 1, 60);

        // Pattern 2: No user interaction indicators (interactive clients have headers)
        if (!$request->header('User-Agent') && !$request->header('Origin')) {
            return true;
        }

        // Pattern 3: Webhook-like patterns (POST with no session context)
        if ($request->method() === 'POST' && !$request->session()->has('chatbot_session')) {
            if (!$request->header('User-Agent')) {
                return true;
            }
        }

        return false;
    }

    private function extractApiKey(Request $request)
    {
        // Check Authorization header
        $auth = $request->header('Authorization', '');
        if (strpos($auth, 'Bearer ') === 0) {
            return substr($auth, 7);
        }

        // Check query parameter (less secure, but needed for some integrations)
        return $request->query('api_key');
    }

    private function isValidMCPKey($key)
    {
        // Check if key starts with correct prefix
        return strpos($key, 'sk_') === 0;
    }
}
