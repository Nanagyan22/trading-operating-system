# Trading Operations Platform — Handover Document

**Version:** 1.0.0
**Current Phase:** 1 — Foundation
**Last Updated:** Phase 1

---

## Project Summary

Professional multi-user trading operations platform. Supports automated signal reception, trade execution, money management, analytics, and AI-powered recommendations.

---

## Architecture Summary

- Laravel 11 (PHP 8.3) web application
- Python 3.11 automation service
- MySQL 8 database (shared)
- Redis 7 (cache, queue, sessions)
- Nginx + Supervisor on Ubuntu VPS

---

## Key Design Decisions

1. **Broker Interface** — `app/Contracts/BrokerInterface.php` — All brokers implement this. Never call broker classes directly.
2. **Strategy Interface** — `app/Contracts/StrategyInterface.php` — All signal strategies implement this.
3. **Repository Pattern** — All database queries go through repositories, never directly in controllers.
4. **User Isolation** — All repository methods filter by `user_id`. This is mandatory.
5. **Python/Laravel Bridge** — Redis pub/sub for commands, shared MySQL for data.

---

## Completed Phases

- [x] Phase 1 — Foundation

---

## What the Next Engineer Must Know

1. The sidebar navigation has placeholder routes. These are intentional and will be replaced phase by phase.
2. The `app/Contracts/` directory will hold all interfaces.
3. The `python/` directory is completely separate from Laravel. It has its own virtualenv.
4. Never use `env()` helper directly in code — always use `config()`.
5. All Blade views extend `layouts.app`.

---

## Current TODO

- [ ] Phase 2: Implement full authentication system
- [ ] Create MySQL database and user
- [ ] Configure Redis connection
- [ ] Set APP_KEY in .env