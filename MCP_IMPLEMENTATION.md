# 🤖 MCP Implementation Guide - Packspaceui

## 📋 Overview

This document describes the Model Context Protocol (MCP) implementation for Packspaceui, enabling interactive AI chatbots (Claude, ChatGPT, Gemini) to manage the entire business while blocking autonomous agents.

**Status:** Early Development (Claude/AI-MCP branch)

---

## 🎯 Architecture Decision: Option B (API Layer)

### Why Option B?

```
Packspaceui (Laravel + PostgreSQL)
           ↓
       API Layer (this implementation)
           ↓
MCP Server (Node.js - future)
           ↓
Chatbots (Claude, ChatGPT, Gemini)
```

**Advantages:**
- ✅ Security: No direct DB access
- ✅ Scalability: Stateless MCP server
- ✅ Multi-tenant: Enforced at API layer
- ✅ Rate limiting: Per-user, per-endpoint
- ✅ Audit trail: All requests logged
- ✅ Language agnostic: Works with any AI platform

---

## 📁 Project Structure

```
packspaceui/
├── app/Http/Controllers/
│   ├── SetupController.php           # API key generation, prompts
│   ├── MCPController.php             # MCP endpoints (orders, clients, reports)
│   └── ...
├── app/Http/Middleware/
│   ├── MCPChatbotOnly.php            # Agent detection & blocking
│   ├── MCPRateLimiter.php            # Sliding window rate limiting
│   └── ...
├── app/Models/
│   ├── ApiKey.php                    # API key model
│   └── ...
├── database/migrations/
│   └── 2026_11_29_create_api_keys_table.php
├── resources/views/
│   └── ai-integration.blade.php      # Multi-language user guide
├── routes/
│   └── api.php                       # MCP routes
├── MCP_IMPLEMENTATION.md             # This file
└── ...
```

---

## 🔑 Key Features

### 1. Single API Key Per User

```
Ahmed (Admin)
    ↓
sk_tenant_firstpaper_xyz789 (ONE KEY)
    ├─ ChatGPT Conversation 1 ✓
    ├─ ChatGPT Conversation 2 ✓
    ├─ Claude Desktop ✓
    ├─ Google Gemini ✓
    └─ All share rate limit (100 req/hour)
```

### 2. Rate Limiting (Sliding Window)

```
Per Role:
├─ Admin: 100 req/hour
├─ Operator: 50 req/hour
├─ Sales: 30 req/hour
└─ Reseller: 20 req/hour

Per Endpoint (soft limit):
├─ orders.list: 10 req/hour
├─ reports.generate: 3 req/hour
└─ ...

All shared across sessions (not per session)
```

### 3. Chatbot-Only Access

```
✅ ALLOWED:
├─ Claude Desktop
├─ ChatGPT Web
├─ ChatGPT App
├─ Google Gemini
└─ Other interactive chatbots

❌ BLOCKED:
├─ Zapier, Make, n8n (automation)
├─ Webhooks
├─ Autonomous agents (AutoGPT, BabyAGI)
└─ Unknown clients
```

### 4. Multi-Language Support

```
French (Français)
├─ Welcome prompt
├─ Setup instructions
├─ Examples
└─ All in context

Arabic (العربية)
├─ Same features
├─ RTL support (future)
└─ Local examples

English (English)
└─ For international users

+ Any other language AI naturally supports
```

---

## 🚀 Setup Steps

### Phase 1: Backend (Current - this branch)

**Files Created:**
- `SetupController.php` - API key generation with multi-language prompts
- `MCPController.php` - API endpoints for orders, clients, reports
- `MCPChatbotOnly.php` - Agent detection middleware
- `MCPRateLimiter.php` - Rate limiting middleware
- `ApiKey.php` - Model for API keys
- `2026_11_29_create_api_keys_table.php` - Database migration
- `ai-integration.blade.php` - Multi-language user guide (French, Arabic, English)
- `routes/api.php` - MCP routes

**Next Steps:**
```bash
# 1. Run migration
php artisan migrate

# 2. Register middleware in bootstrap/app.php
# 3. Test API key generation
# 4. Test rate limiting
```

### Phase 2: MCP Server (Node.js - Future)

Create `mcp-server/` directory:
```
mcp-server/
├── src/
│   ├── server.ts          # MCP server implementation
│   ├── api-client.ts      # HTTP wrapper to Laravel
│   ├── rate-limiter.ts    # Client-side rate limiting
│   └── handlers/
│       ├── orders.ts
│       ├── clients.ts
│       ├── reports.ts
│       └── ...
├── package.json
├── tsconfig.json
└── Dockerfile
```

### Phase 3: Deployment (Docker)

```yaml
# docker-compose.yml additions
mcp-server:
  build: ./mcp-server
  ports:
    - "3001:3001"
  environment:
    - MCP_API_URL=http://laravel:8000/api
    - NODE_ENV=production
  depends_on:
    - laravel
```

---

## 🔐 Security Layers

### Layer 1: API Key Generation
- Unique key per user: `sk_{tenant_id}_{random_32_chars}`
- Stored hashed in DB
- Expires after 1 month (configurable)

### Layer 2: Chatbot-Only Middleware
- User-Agent detection (Claude, ChatGPT, Gemini)
- Origin header validation
- Request pattern analysis
- Blocks known agent frameworks

### Layer 3: Rate Limiting
- Sliding window (per hour)
- Per-user limits (not per session)
- Endpoint-specific soft limits
- Graceful degradation

### Layer 4: Multi-Tenant Isolation
- tenant_id filter on all queries
- Role-based access control
- User can only see own data

### Layer 5: Audit Trail
- All requests logged
- Timestamps, user, endpoint, response
- Query: `SELECT * FROM mcp_audit_logs WHERE user_id = ?`

---

## 📊 Database Schema

```sql
CREATE TABLE api_keys (
    id BIGINT PRIMARY KEY,
    tenant_id VARCHAR(255),
    user_id BIGINT,
    key VARCHAR(255) UNIQUE,
    role ENUM('admin', 'operator', 'sales', 'reseller'),
    rate_limit_tier VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_by_user_id BIGINT,
    shared_with_users JSON,
    expires_at TIMESTAMP,
    rotated_at TIMESTAMP,
    revoked_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP,
    
    UNIQUE(tenant_id, user_id, is_active),
    INDEX(tenant_id),
    INDEX(user_id),
    INDEX(key),
    INDEX(is_active)
);

-- Query for active keys
SELECT * FROM api_keys 
WHERE tenant_id = 'firstpaper' 
AND user_id = 'ahmed_1'
AND is_active = TRUE
AND expires_at > NOW();
```

---

## 🔌 API Endpoints

### Setup Endpoints

```http
POST /api/setup/generate-key
Authorization: Bearer {user_token}

Response:
{
    "message": "API key generated successfully",
    "key": "sk_tenant_firstpaper_xyz789",
    "expires_at": "2026-12-29T10:30:00Z",
    "prompts": {
        "fr": {
            "name": "Packspaceui Assistant",
            "description": "Votre assistant IA personnel",
            "prompt": "Vous êtes un assistant...",
            "copy_text": "Copiez ce texte..."
        },
        "ar": {
            "name": "مساعد Packspaceui",
            "description": "مساعدك الشخصي",
            "prompt": "أنت مساعد ذكي...",
            "copy_text": "انسخ هذا النص..."
        }
    }
}
```

### MCP Endpoints

```http
GET /api/mcp/orders
GET /api/mcp/orders/{id}
GET /api/mcp/clients
GET /api/mcp/clients/{id}
GET /api/mcp/products
GET /api/mcp/reports/revenue?period=month
GET /api/mcp/reports/sales?period=month
GET /api/mcp/reports/analytics

Authorization: Bearer {api_key}

Response:
{
    "success": true,
    "data": [...],
    "X-RateLimit-Limit": 100,
    "X-RateLimit-Remaining": 97,
    "X-RateLimit-Reset": 1701345599
}
```

---

## 👥 User Flow

### 1. Admin Generates API Key
```
Admin → Dashboard → AI Integration
                 → Click "Generate API Key"
                 → Select Language (French/Arabic)
                 → Copy Prompt
```

### 2. Admin Gets Multi-Language Prompt
```
French:
"Vous êtes un assistant IA expert pour Packspaceui...
Clé API: sk_tenant_firstpaper_xyz
..."

Arabic:
"أنت مساعد ذكي متخصص في منصة Packspaceui...
مفتاح API: sk_tenant_firstpaper_xyz
..."
```

### 3. Admin Pastes Prompt into AI
```
Claude Desktop:
  Settings → Developer → MCP Servers
  Paste prompt → Restart

ChatGPT:
  Settings → Custom Instructions
  Paste prompt → Done

Google Gemini:
  New chat → Paste prompt → Done
```

### 4. AI Assistant Works
```
User: "Show me my orders"
AI reads prompt → Makes API call → Returns data
AI: "You have 23 orders in November 2026..."

User: "Create order for Ahmed"
AI: Makes POST call → Returns confirmation
AI: "Order created ORD-2026-45631"

All in French/Arabic/English as needed
```

---

## 🌍 Multi-Region Support

```
✅ WORKS EVERYWHERE:

Maroc (Morocco)
├─ Fez, Marrakech, Casablanca
├─ Uses DH (Moroccan Dirham)
└─ Darija language support

Égypte (Egypt)
├─ Cairo, Alexandria, Giza
├─ Uses EGP (Egyptian Pound)
└─ Egyptian Arabic support

France (France)
├─ Paris, Lyon, Marseille
├─ Uses EUR (Euro)
└─ French language support

Canada (Canada)
├─ Toronto, Montreal, Vancouver
├─ Uses CAD (Canadian Dollar)
└─ French/English support

+ Any other region
  Language: AI handles automatically
  Currency: Stored in product pricing
  Timezone: User preferences
```

**Key Point:** Architecture is 100% region-agnostic. The MCP is just a data broker. The AI platform itself handles language translation and local context.

---

## 🧪 Testing

### Local Testing

```bash
# 1. Generate test API key
php artisan tinker
> $user = User::find(1);
> $key = \App\Models\ApiKey::create([...]);

# 2. Test endpoints
curl -H "Authorization: Bearer {key}" http://localhost:8000/api/mcp/orders

# 3. Check rate limiting
# Make 101 requests → Should get 429 Too Many Requests on 101st

# 4. Test agent blocking
curl -H "User-Agent: AutoGPT/1.0" http://localhost:8000/api/mcp/orders
# Should return 403 Agent Denied
```

### Production Testing

```bash
# 1. Deploy to staging
git push -u origin claude/ai-mcp
# → Creates PR

# 2. Run migrations
php artisan migrate --env=staging

# 3. Test with real Claude
# → Use Claude Desktop with real API key

# 4. Monitor logs
tail -f storage/logs/mcp.log
grep "AGENT_DENIED" storage/logs/mcp.log
grep "RATE_LIMIT" storage/logs/mcp.log
```

---

## 📈 Monitoring & Logs

### Log Rate Limiting

```php
// In MCPRateLimiter.php
// All rate limit hits logged to Redis
mcp_requests_userid → counter
mcp_audit_userid_timestamp → {request_data}
```

### Monitor Agent Attempts

```bash
# See blocked agent attempts
SELECT * FROM mcp_audit_logs 
WHERE status = 'AGENT_DENIED' 
ORDER BY created_at DESC;

# See rate limit hits
SELECT * FROM mcp_audit_logs 
WHERE status = 'RATE_LIMIT_EXCEEDED' 
ORDER BY created_at DESC;
```

---

## 🚀 Deployment Checklist

- [ ] Database migration created and tested
- [ ] API key model and routes registered
- [ ] Middleware registered in `bootstrap/app.php`
- [ ] SetupController tested
- [ ] MCPController tested
- [ ] Rate limiter tested
- [ ] Agent blocking tested
- [ ] Multi-language prompts verified
- [ ] UI guide (ai-integration.blade.php) deployed
- [ ] Environment variables configured
- [ ] Logging configured
- [ ] Monitoring set up

---

## 📚 Documentation Links

- [MCP Spec](https://modelcontextprotocol.io/) - Official MCP documentation
- [Claude Integration](https://claude.ai/docs) - Claude Desktop setup
- [ChatGPT Custom Instructions](https://platform.openai.com/) - ChatGPT setup
- [Google Gemini API](https://ai.google.dev/) - Gemini setup

---

## 🎯 Next Steps

1. **Merge to Main** (after review)
2. **Create MCP Server** (Node.js, `mcp-server/` directory)
3. **Docker Deployment** (add to `docker-compose.yml`)
4. **User Onboarding** (email templates, tutorials)
5. **Monitoring Dashboard** (view API key usage, rate limits, audit logs)
6. **Advanced Features**:
   - API key rotation UI
   - Per-team API keys
   - Webhook support (future - for specific use cases)
   - Custom rate limits (per customer)
   - API usage analytics

---

## 💬 Questions?

This is just the backend foundation. The MCP server and full integration will follow once this is reviewed and merged.

### Key Decisions Made:
- ✅ Single API key per user (not per session)
- ✅ Rate limiting shared across all sessions
- ✅ Chatbot-only middleware to block agents
- ✅ Multi-language prompts (French, Arabic, English)
- ✅ No direct DB access (via API layer)
- ✅ Multi-tenant isolation enforced at every layer

Good luck! 🚀
