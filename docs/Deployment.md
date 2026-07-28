# Trading Operations Platform — Deployment Guide

**Version:** 1.0.0
**Phase:** 1 — Foundation
**Last Updated:** Phase 1

---

## Target Environment

- **OS:** Ubuntu 22.04 LTS
- **Web Server:** Nginx
- **PHP:** 8.3+
- **Database:** MySQL 8
- **Cache/Queue:** Redis 7
- **Process Manager:** Supervisor
- **SSL:** Let's Encrypt via Certbot

---

## Local Development Setup

```bash
# 1. Install Laravel
composer create-project laravel/laravel trading-platform
cd trading-platform

# 2. Install PHP dependencies
composer install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Install Node dependencies
npm install

# 5. Build assets
npm run build

# 6. Run migrations
php artisan migrate

# 7. Start development server
php artisan serve
```

---

## Full VPS Deployment

Full step-by-step VPS deployment is covered in Phase 23.

---

## Process Management

```
Supervisor manages:
├── Laravel Queue Worker
├── Laravel Scheduler
└── Python Automation Service
```

Configuration files will be generated in Phase 23.