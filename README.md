# Trading Operations Platform

A production-quality, multi-user automated trading management platform.

## Technology Stack

- **Backend:** Laravel 11, PHP 8.3+
- **Frontend:** Blade, TailwindCSS v3, AlpineJS v3, Chart.js v4
- **Database:** MySQL 8
- **Cache/Queue:** Redis 7
- **Automation:** Python 3.11, Telethon, Playwright
- **Analytics:** Pandas, Scikit-learn

## Key Features

- 🏦 **Broker Interface** — Abstract broker layer supporting multiple platforms
- 🧠 **Strategy Engine** — Pluggable signal source architecture
- 🤖 **AI Engine** — Standalone recommendation engine
- 🔁 **Replay System** — Test historical signals with different parameters
- 📡 **Live Command Center** — Real-time trading operations dashboard
- 💰 **Money Management** — Full staking progression and risk management
- 📊 **Analytics** — Deep historical performance analysis

## Quick Start

```bash
# Install PHP dependencies
composer install

# Copy and configure environment
cp .env.example .env
php artisan key:generate

# Install Node dependencies and build assets
npm install && npm run build

# Run database migrations
php artisan migrate

# Start development server
php artisan serve
```

Then visit `http://localhost:8000`

## System Health

Check infrastructure status at: `http://localhost:8000/health`

JSON endpoint: `http://localhost:8000/health/json`

## Project Structure

```
trading-platform/
├── app/
│   ├── Contracts/      ← Broker + Strategy interfaces
│   ├── Services/
│   │   ├── Brokers/    ← Broker implementations
│   │   ├── Strategies/ ← Strategy implementations
│   │   ├── AI/         ← AI recommendation engine
│   │   └── Replay/     ← Replay system
│   └── Repositories/   ← Data access layer
├── python/             ← Automation service
└── docs/               ← Full documentation
```

## Documentation

- [Architecture](docs/Architecture.md)
- [Database](docs/Database.md)
- [API](docs/API.md)
- [Deployment](docs/Deployment.md)
- [Handover](docs/Handover.md)

## Current Phase

**Phase 1 — Foundation** ✅

See [CHANGELOG.md](CHANGELOG.md) for full progress.