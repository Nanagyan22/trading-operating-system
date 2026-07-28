# Trading Operations Platform — Database Documentation

**Version:** 1.0.0
**Phase:** 1 — Foundation
**Last Updated:** Phase 1

---

## Database Engine

MySQL 8 with `utf8mb4` charset and `utf8mb4_unicode_ci` collation.

All tables use InnoDB engine for foreign key support and ACID compliance.

---

## Phase 1 Tables (Laravel Framework)

These tables are created by Laravel's built-in migrations.

### users
| Column | Type | Notes |
|---|---|---|
| id | bigint unsigned | Primary key |
| name | varchar(255) | |
| email | varchar(255) | Unique |
| email_verified_at | timestamp | Nullable |
| password | varchar(255) | Bcrypt hashed |
| remember_token | varchar(100) | Nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### password_reset_tokens
| Column | Type | Notes |
|---|---|---|
| email | varchar(255) | Primary key |
| token | varchar(255) | Hashed |
| created_at | timestamp | Nullable |

### sessions
| Column | Type | Notes |
|---|---|---|
| id | varchar(255) | Primary key |
| user_id | bigint unsigned | Nullable, indexed |
| ip_address | varchar(45) | Nullable |
| user_agent | text | Nullable |
| payload | longtext | |
| last_activity | int | Indexed |

### cache
| Column | Type | Notes |
|---|---|---|
| key | varchar(255) | Primary key |
| value | mediumtext | |
| expiration | int | |

### jobs
| Column | Type | Notes |
|---|---|---|
| id | bigint unsigned | Primary key |
| queue | varchar(255) | Indexed |
| payload | longtext | |
| attempts | tinyint unsigned | |
| reserved_at | int unsigned | Nullable |
| available_at | int unsigned | |
| created_at | int unsigned | |

### failed_jobs
| Column | Type | Notes |
|---|---|---|
| id | bigint unsigned | Primary key |
| uuid | varchar(255) | Unique |
| connection | text | |
| queue | text | |
| payload | longtext | |
| exception | longtext | |
| failed_at | timestamp | |

---

## Upcoming Tables (Added per phase)

Tables will be documented here as each phase is completed.

- Phase 2: `personal_access_tokens`
- Phase 3: `user_profiles`, `user_settings`
- Phase 4: `brokers`, `broker_configurations`
- Phase 5: `strategies`, `user_strategies`
- Phase 6: `trading_accounts`, `trading_account_credentials`, `balance_snapshots`
- Phase 7: `telegram_sessions`, `telegram_channels`, `user_telegram_channels`
- Phase 8: `raw_signals`, `parsed_signals`, `signal_rules`
- Phase 9: `trades`, `trade_queue`, `trade_executions`
- Phase 10: `replay_sessions`, `replay_trades`
- Phase 11: `money_management_settings`, `staking_progressions`
- Phase 14: `analytics_snapshots`
- Phase 15: `ai_recommendations`
- Phase 19: `notification_settings`, `notifications`
- Phase 20: `audit_logs`