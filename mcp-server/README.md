# 🤖 Packspaceui MCP Server

Model Context Protocol server enabling Claude, ChatGPT, and Gemini to manage Packspaceui business operations.

**Status:** Production Ready | Node.js 18+ | TypeScript

---

## 🎯 Overview

This is a **Node.js MCP server** that provides tools for AI chatbots to query and analyze business data from Packspaceui via the Laravel API.

### Key Features

✅ **Multi-Language Support**
- French (Français)
- Arabic (العربية)
- English

✅ **Business Tools**
- Orders management
- Client profiles
- Product catalog
- Financial reports
- Sales analytics

✅ **Security**
- API key authentication
- Rate limiting enforcement
- Multi-tenant isolation
- Chatbot-only access

✅ **Performance**
- Stateless design
- Efficient caching
- Timeout protection
- Error handling

---

## 📦 Installation

### Prerequisites

- Node.js 18+ 
- npm or yarn
- Running Packspaceui Laravel instance
- Valid API key (from SetupController)

### Setup

```bash
# 1. Install dependencies
npm install

# 2. Configure environment
cp .env.example .env

# Edit .env with your settings:
# MCP_API_URL=http://localhost:8000/api
# MCP_API_KEY=sk_your_key_from_packspaceui

# 3. Build
npm run build

# 4. Start
npm start
```

### Development

```bash
# Watch mode with hot reload
npm run dev:watch

# Or with ts-node
npm run dev
```

---

## 🚀 Usage

### Local Testing

```bash
# Start server
npm run dev

# Server listens on stdio (Claude Desktop standard)
```

### Docker

```bash
# Build image
docker build -t packspaceui-mcp .

# Run container
docker run -e MCP_API_URL=http://laravel:8000/api \
           -e MCP_API_KEY=sk_your_key \
           packspaceui-mcp

# Or with docker-compose
docker-compose up mcp-server
```

### Docker Compose Integration

Add to `docker-compose.yml`:

```yaml
services:
  mcp-server:
    build: ./mcp-server
    container_name: packspaceui-mcp
    environment:
      - MCP_API_URL=http://laravel:8000/api
      - MCP_API_KEY=${MCP_API_KEY}
      - NODE_ENV=production
      - LOG_LEVEL=info
    ports:
      - "3001:3001"
    depends_on:
      - laravel
    restart: unless-stopped
    networks:
      - packspaceui-network

networks:
  packspaceui-network:
    driver: bridge
```

---

## 🛠️ Available Tools

### Orders

**`list_orders`** - List all orders with filtering
- Parameters: `status`, `limit`, `offset`, `language`
- Returns: Paginated list of orders with client info and amounts

**`get_order`** - Get specific order details
- Parameters: `order_id`, `language`
- Returns: Complete order information

### Clients

**`list_clients`** - List all clients
- Parameters: `search`, `limit`, `offset`, `language`
- Returns: Clients with order history and totals

**`get_client`** - Get client profile
- Parameters: `client_id`, `language`
- Returns: Client details + recent orders

### Products

**`list_products`** - List products with inventory
- Parameters: `category`, `search`, `limit`, `language`
- Returns: Products with prices and stock levels

### Reports

**`get_revenue_report`** - Revenue analysis
- Parameters: `period` (day/week/month/year), `language`
- Returns: Total revenue, order count, breakdown by status

**`get_sales_report`** - Sales analysis with top clients
- Parameters: `period`, `language`
- Returns: Top performing clients

**`get_analytics_report`** - Overall business metrics
- Parameters: `language`
- Returns: Total orders, revenue, clients, 30-day stats

### System

**`health_check`** - Verify server and API connectivity
- Returns: Status and connection details

---

## 📝 Examples

### Claude Desktop

```
User: "Show my orders from this month"
Claude → list_orders(period: "month", language: "en")
Claude: "You have 23 orders in November 2026 worth $45,000..."

User: "What's my revenue?"
Claude → get_revenue_report(period: "month", language: "en")
Claude: "Your November revenue is $125,000, up 15%..."

User: "Who are my top clients?"
Claude → get_sales_report(period: "month", language: "en")
Claude: "Top 3 clients: FirstPaper ($25k), PrintNow ($18k)..."
```

### ChatGPT

```
User: "أظهر لي طلباتي الأخيرة"
ChatGPT → list_orders(limit: 10, language: "ar")
ChatGPT: "إليك أحدث 10 طلبات..."
```

### Google Gemini

```
User: "Affiche mon inventaire"
Gemini → list_products(language: "fr")
Gemini: "Voici votre catalogue: 500 flyers A4, 200 brochures..."
```

---

## 🔐 Security

### API Key Management

```bash
# API keys are:
# ✅ Generated in Packspaceui dashboard (SetupController)
# ✅ Sent as Bearer token in Authorization header
# ✅ Validated by Laravel middleware
# ✅ Rate-limited per user/role
# ✅ Rotatable and revokable
```

### Authentication Flow

```
User (Claude/ChatGPT/Gemini)
  ↓
MCP Server
  ↓ (Bearer token)
Laravel API
  ↓ (validates API key)
Database (returns data)
```

### Best Practices

```env
# ✅ DO: Store securely
MCP_API_KEY=sk_your_secure_key

# ❌ DON'T: Expose in logs
# MCP_API_KEY shown here

# ✅ DO: Rotate regularly
# Update MCP_API_KEY monthly

# ✅ DO: Use environment variables
# Never hardcode keys
```

---

## 📊 Logging

The server logs all operations to stdout with timestamps and severity levels.

```bash
# Start with debug logging
LOG_LEVEL=debug npm start

# Levels: debug, info, warn, error
```

Example output:

```
[12:34:56] INFO - MCP Server started
[12:34:57] DEBUG - Tool called: list_orders
[12:34:58] INFO - API request: GET /api/mcp/orders
[12:34:59] DEBUG - Response: 23 orders found
```

---

## 🧪 Testing

```bash
# Run test suite
npm test

# With coverage
npm test -- --coverage

# Watch mode
npm test -- --watch
```

---

## 📈 Monitoring

### Health Check

```bash
# Check if server is running
curl http://localhost:3001/health

# Docker
docker exec packspaceui-mcp npm run health
```

### Metrics

The server tracks:
- Total API calls
- Average response time
- Error rate
- Cache hit rate

---

## 🐛 Troubleshooting

### "API Connection Failed"

```bash
# Check environment variables
env | grep MCP

# Verify Laravel is running
curl http://localhost:8000/api/health

# Test API key
curl -H "Authorization: Bearer YOUR_KEY" \
  http://localhost:8000/api/mcp/orders
```

### "Rate Limit Exceeded"

```
This error comes from the Laravel API, not the MCP server.
Check your API key's rate limit tier in Packspaceui dashboard.
Admin: 100 req/hour
Operator: 50 req/hour
Sales: 30 req/hour
Reseller: 20 req/hour
```

### Timeout Issues

```bash
# Increase timeout in .env
MCP_TIMEOUT=60000  # 60 seconds

# Check Laravel response time
time curl http://localhost:8000/api/mcp/orders
```

---

## 📚 Architecture

```
MCP Server (Node.js)
├── server.ts              # Main MCP server
├── api-client.ts          # HTTP wrapper to Laravel
├── handlers/
│   ├── orders.ts          # Order operations
│   ├── clients.ts         # Client operations
│   ├── products.ts        # Product operations
│   └── reports.ts         # Report generation
└── utils/
    └── formatters.ts      # Multi-language formatting
```

**Data Flow:**

```
Claude/ChatGPT/Gemini
        ↓ (MCP protocol)
    MCP Server
        ↓ (HTTP + Bearer token)
    Laravel API
        ↓ (Validation + Query)
    PostgreSQL Database
```

---

## 🚀 Deployment

### Production Checklist

- [ ] Set `NODE_ENV=production`
- [ ] Use strong API key
- [ ] Set appropriate `LOG_LEVEL`
- [ ] Configure health checks
- [ ] Set resource limits
- [ ] Enable monitoring
- [ ] Setup error tracking
- [ ] Use HTTPS for API calls

### Environment Variables

```env
NODE_ENV=production
LOG_LEVEL=warn
MCP_API_URL=https://api.production.com/api
MCP_API_KEY=sk_production_key_here
MCP_TIMEOUT=30000
```

---

## 📞 Support

### Common Issues

1. **Connection refused**
   - Verify Laravel is running
   - Check MCP_API_URL in .env

2. **API Key invalid**
   - Regenerate in Packspaceui dashboard
   - Check Bearer token format

3. **Response timeout**
   - Increase MCP_TIMEOUT
   - Check Laravel performance

4. **Rate limit errors**
   - Wait for next hour window
   - Check if using correct API key
   - Contact admin for key upgrade

---

## 📄 License

MIT - See LICENSE file

---

## 🔗 Related

- [Packspaceui Main](../README.md)
- [MCP Implementation Guide](../MCP_IMPLEMENTATION.md)
- [Laravel Backend](../app/Http/Controllers/MCPController.php)
- [Claude Integration](https://claude.ai/docs)

---

## 🎯 Next Steps

- [ ] Setup CI/CD pipeline
- [ ] Add monitoring dashboard
- [ ] Implement webhook support
- [ ] Add caching layer
- [ ] Performance optimization
- [ ] Multi-region support

**Ready to empower your team with AI! 🚀**
