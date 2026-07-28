# Changelog

All notable changes to the Trading Operations Platform are documented here.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

---

## [1.0.0] — Phase 1 — Foundation

### Added
- Laravel 11 project initialization
- Environment configuration (.env + .env.example)
- MySQL database configuration (utf8mb4)
- Redis configuration (cache, queue, sessions)
- Tailwind CSS v3 compilation pipeline via Vite
- AlpineJS v3 integration with global stores
- Chart.js v4 integration with dark theme defaults
- System Health Check Controller with PHP, MySQL, Redis, Queue, and Storage diagnostics
- Health Check visual dashboard (`/health`)
- Health Check JSON endpoint (`/health/json`) — Returns HTTP 200/503
- Base Blade layout (`layouts/app.blade.php`) with sidebar navigation
- Welcome/initialization page with architecture overview
- Phase progress tracker
- Modular folder structure:
  - `app/Contracts/`
  - `app/Services/Brokers/`
  - `app/Services/Strategies/`
  - `app/Services/AI/`
  - `app/Services/Replay/`
  - `app/Repositories/`
  - `python/services/brokers/`
  - `python/services/strategies/`
  - `python/utils/`
- Full documentation scaffold:
  - `README.md`
  - `CHANGELOG.md`
  - `docs/Architecture.md`
  - `docs/Database.md`
  - `docs/API.md`
  - `docs/Deployment.md`
  - `docs/Handover.md`
- Global Alpine stores (notifications, ui, platform)
- Global utility functions (formatCurrency, formatPercentage, timeAgo, debounce)
- Placeholder route structure for all future phases
- Production-ready CSS component library (cards, buttons, forms, badges, tables)

### Infrastructure
- Vite 5 asset bundler
- PostCSS + Autoprefixer
- predis/predis Redis client

---

## [Unreleased]

### Planned — Phase 2
- Full authentication system
- Registration with email verification
- Login with rate limiting
- Password reset
- Laravel Sanctum API authentication