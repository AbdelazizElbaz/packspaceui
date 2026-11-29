# 🚀 Deployment Guide - Packspaceui with MCP

Complete deployment guide for running Packspaceui with MCP server using Docker.

---

## 📋 Prerequisites

- Docker & Docker Compose installed
- GitHub account (for container registry)
- PostgreSQL 16+
- Redis 7+
- Node.js 18+ (for local development)
- PHP 8.2 (for local development)

---

## 🐳 Docker Compose Setup

### 1. Local Development

```bash
# Clone repository
git clone https://github.com/AbdelazizElbaz/packspaceui.git
cd packspaceui

# Copy environment file
cp .env.example .env

# Start containers (development profile)
docker-compose --profile dev up -d

# Or without dev tools
docker-compose up -d

# Run migrations
docker-compose exec laravel php artisan migrate

# Generate initial data
docker-compose exec laravel php artisan db:seed

# View logs
docker-compose logs -f laravel
docker-compose logs -f mcp-server
```

### 2. Production Deployment

```bash
# Start with production profile
docker-compose --profile prod up -d

# Check health
docker-compose ps

# View logs
docker-compose logs --tail=100 -f laravel
```

### Services Running

```
✅ PostgreSQL (port 5432)
✅ Redis (port 6379)
✅ Laravel API (port 8000)
✅ MCP Server (port 3001)
✅ Nginx Reverse Proxy (port 80/443) - prod only
✅ Adminer DB UI (port 8080) - dev only
✅ Redis Commander (port 8081) - dev only
```

---

## 🔧 Configuration

### Environment Variables

```env
# Database
DB_HOST=postgres              # Docker Compose service name
DB_DATABASE=packspaceui
DB_USERNAME=packspaceui
DB_PASSWORD=your_secure_password

# Redis
REDIS_HOST=redis              # Docker Compose service name
REDIS_PASSWORD=your_redis_password

# MCP
MCP_API_KEY=sk_your_api_key   # Generate in dashboard
MCP_ENABLED=true
MCP_API_URL=http://laravel:8000/api

# Application
APP_ENV=production
APP_DEBUG=false
APP_URL=https://packspaceui.example.com
```

### Database Setup

```bash
# Run migrations
docker-compose exec laravel php artisan migrate

# Seed test data
docker-compose exec laravel php artisan db:seed

# Reset database
docker-compose exec laravel php artisan migrate:fresh --seed
```

---

## 🔐 Security Setup

### Generate Application Key

```bash
docker-compose exec laravel php artisan key:generate
```

### Configure SSL/TLS (Production)

```bash
# Create certs directory
mkdir -p certs

# Generate self-signed certificate (or use Let's Encrypt)
openssl req -x509 -newkey rsa:4096 -keyout certs/key.pem \
  -out certs/cert.pem -days 365 -nodes

# In production, use proper certificates from Let's Encrypt or your provider
```

### Setup API Key for MCP

1. Start containers
2. Access Laravel shell:
   ```bash
   docker-compose exec laravel php artisan tinker
   ```
3. Generate API key:
   ```php
   > $user = \App\Models\User::find(1);
   > $key = \App\Models\ApiKey::create([
       'tenant_id' => $user->tenant_id,
       'user_id' => $user->id,
       'key' => 'sk_' . $user->tenant_id . '_' . \Illuminate\Support\Str::random(32),
       'role' => 'admin',
       'rate_limit_tier' => 'unlimited',
       'is_active' => true,
       'created_by_user_id' => $user->id,
       'expires_at' => now()->addMonth(),
     ]);
   > $key->key
   ```
4. Set `MCP_API_KEY` in .env

---

## 📊 Docker Compose Architecture

```
┌─────────────────────────────────────────┐
│          Docker Compose Network          │
├─────────────────────────────────────────┤
│                                         │
│  ┌──────────────────────────────────┐  │
│  │   Nginx Reverse Proxy (prod)     │  │
│  │   Port: 80/443                   │  │
│  └───────────────────┬──────────────┘  │
│                      │                  │
│  ┌──────────────────────────────────┐  │
│  │   Laravel API (PHP-FPM)          │  │
│  │   Port: 8000                     │  │
│  │   - Business Logic               │  │
│  │   - MCP API Endpoints            │  │
│  │   - User Management              │  │
│  └───────┬──────────────────────────┘  │
│          │                              │
│  ┌───────┴──────────────────────────┐  │
│  │      PostgreSQL Database         │  │
│  │      Port: 5432                  │  │
│  │      Data Volume: postgres_data  │  │
│  └──────────────────────────────────┘  │
│                                         │
│  ┌──────────────────────────────────┐  │
│  │   MCP Server (Node.js)           │  │
│  │   Port: 3001                     │  │
│  │   - AI Tool Handlers             │  │
│  │   - Multi-Language Support       │  │
│  │   - Rate Limiting                │  │
│  └──────────────────────────────────┘  │
│                                         │
│  ┌──────────────────────────────────┐  │
│  │   Redis Cache                    │  │
│  │   Port: 6379                     │  │
│  │   Data Volume: redis_data        │  │
│  └──────────────────────────────────┘  │
│                                         │
│  Optional (dev):                       │
│  ┌──────────────────────────────────┐  │
│  │   Adminer (DB UI) - Port 8080    │  │
│  │   Redis Commander - Port 8081    │  │
│  └──────────────────────────────────┘  │
│                                         │
└─────────────────────────────────────────┘
```

---

## 🚀 CI/CD Pipelines

### GitHub Actions Workflows

#### 1. Test Pipeline (`.github/workflows/test.yml`)

Runs on:
- Push to main, claude/* branches
- Pull requests

Tasks:
- PHP Unit Tests
- MCP Server Tests
- Code Quality Checks (PHP-CS-Fixer)
- Coverage Reports

```bash
# Trigger manually
gh workflow run test.yml
```

#### 2. Docker Build & Push (`.github/workflows/docker.yml`)

Runs on:
- Push to main (builds and pushes images)
- Pull requests (builds, doesn't push)
- Tags (builds and pushes with semver)

Builds:
- Laravel image: `ghcr.io/abdelazizelbaz/packspaceui-laravel:TAG`
- MCP image: `ghcr.io/abdelazizelbaz/packspaceui-mcp:TAG`

Includes:
- Multi-platform builds (amd64, arm64)
- Layer caching
- Trivy security scanning

#### 3. Deployment Pipeline (`.github/workflows/deploy.yml`)

Runs on:
- Push of version tags (v*.*.*)

Tasks:
- Create GitHub Release
- Push docker images
- Health checks
- Notifications

```bash
# Trigger deployment
git tag v1.0.0
git push origin v1.0.0
```

---

## 📈 Health Checks

### Laravel Health

```bash
curl http://localhost:8000/up
# Returns: "OK" if healthy
```

### MCP Server Health

```bash
curl http://localhost:3001/health
# Returns: MCP server status
```

### Docker Compose Health

```bash
docker-compose ps

# Should show:
# postgres    - healthy
# redis       - healthy
# laravel     - up
# mcp-server  - up
# nginx       - up (prod)
```

---

## 🔄 Database Backups

### Automatic Backups

```bash
# Create backup script
cat > backup.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="./backups"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

mkdir -p $BACKUP_DIR

# Backup PostgreSQL
docker-compose exec -T postgres pg_dump -U packspaceui packspaceui \
  > $BACKUP_DIR/db_$TIMESTAMP.sql

# Compress
gzip $BACKUP_DIR/db_$TIMESTAMP.sql

echo "Backup completed: $BACKUP_DIR/db_$TIMESTAMP.sql.gz"
EOF

chmod +x backup.sh
./backup.sh
```

### Restore from Backup

```bash
# Restore PostgreSQL
docker-compose exec -T postgres psql -U packspaceui packspaceui \
  < backups/db_20240101_120000.sql
```

---

## 🔧 Troubleshooting

### Services won't start

```bash
# Check logs
docker-compose logs

# Check port availability
lsof -i :8000
lsof -i :5432
lsof -i :6379

# Rebuild images
docker-compose build --no-cache

# Start fresh
docker-compose down -v
docker-compose up -d
```

### Database connection errors

```bash
# Check database service
docker-compose ps postgres

# Test connection
docker-compose exec postgres psql -U packspaceui -d packspaceui -c "SELECT 1"

# View logs
docker-compose logs postgres
```

### MCP Server not responding

```bash
# Check MCP service
docker-compose ps mcp-server

# View MCP logs
docker-compose logs mcp-server

# Test connection
curl -v http://localhost:3001/health

# Check API key
docker-compose exec mcp-server env | grep MCP_
```

### High memory usage

```bash
# Check resource usage
docker stats

# Limit resources in docker-compose.yml
# Add under service:
# deploy:
#   resources:
#     limits:
#       cpus: '1'
#       memory: 512M
```

---

## 📚 Additional Resources

- [Docker Documentation](https://docs.docker.com)
- [Docker Compose Docs](https://docs.docker.com/compose)
- [Laravel Deployment](https://laravel.com/docs/deployment)
- [MCP Implementation Guide](./MCP_IMPLEMENTATION.md)
- [MCP Server README](./mcp-server/README.md)

---

## 🎯 Quick Start Checklist

- [ ] Clone repository
- [ ] Copy `.env.example` → `.env`
- [ ] Configure environment variables
- [ ] Run `docker-compose up -d`
- [ ] Run migrations: `docker-compose exec laravel php artisan migrate`
- [ ] Generate API key
- [ ] Test Laravel: `curl http://localhost:8000/up`
- [ ] Test MCP: `curl http://localhost:3001/health`
- [ ] Access Adminer: http://localhost:8080 (dev)
- [ ] Start using MCP with Claude/ChatGPT/Gemini!

---

## 🚀 Ready to Deploy!

Your Packspaceui MCP system is now fully containerized and ready for production deployment!

For questions or issues, see the [MCP Implementation Guide](./MCP_IMPLEMENTATION.md).

Happy coding! 🎉
