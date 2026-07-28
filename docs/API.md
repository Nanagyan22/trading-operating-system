# Trading Operations Platform — API Documentation

**Version:** 1.0.0
**Phase:** 1 — Foundation
**Last Updated:** Phase 1

---

## Authentication

All API endpoints (except health check) require a Sanctum bearer token.

```
Authorization: Bearer {token}
```

---

## Phase 1 Endpoints

### Health Check

#### GET /health
Returns the visual health check page.

#### GET /health/json
Returns machine-readable system status.

**Response (200 — Healthy):**
```json
{
    "status": "healthy",
    "timestamp": "2024-01-01T00:00:00+00:00",
    "version": "1.0.0",
    "environment": "local",
    "checks": {
        "php": true,
        "database": true,
        "redis": true,
        "queue": true,
        "storage": true
    },
    "details": {
        "php": { "passing": true, "message": "PHP 8.3.x — meets minimum requirement" },
        "database": { "passing": true, "message": "MySQL connected — version 8.0.x" },
        "redis": { "passing": true, "message": "Redis connected — ping/write/read all passing" },
        "queue": { "passing": true, "message": "Queue driver 'redis' is reachable" },
        "storage": { "passing": true, "message": "Storage is writable — read/write verified" }
    }
}
```

**Response (503 — Degraded):**
```json
{
    "status": "degraded",
    "checks": {
        "database": false,
        ...
    }
}
```

---

## Upcoming Endpoints

Documented as each phase is completed.