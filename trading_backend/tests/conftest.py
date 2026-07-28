# =============================================================================
# tests/conftest.py
# Shared fixtures for the entire test suite
# =============================================================================

from __future__ import annotations

import asyncio
import json
from datetime import datetime
from decimal import Decimal
from typing import AsyncGenerator
from unittest.mock import AsyncMock, MagicMock, patch

import pytest
import pytest_asyncio
import redis.asyncio as aioredis

# =============================================================================
# EVENT LOOP — Single shared loop for all async tests
# =============================================================================

@pytest.fixture(scope="session")
def event_loop():
    """Create a single event loop for the entire test session."""
    loop = asyncio.new_event_loop()
    yield loop
    loop.close()


# =============================================================================
# MOCK REDIS CLIENT
# =============================================================================

@pytest.fixture
def mock_redis() -> AsyncMock:
    """
    A fully mocked async Redis client.
    All pub/sub and get/set operations are no-ops by default.
    Individual tests can override specific methods as needed.
    """
    client = AsyncMock(spec=aioredis.Redis)
    client.publish = AsyncMock(return_value=1)
    client.get     = AsyncMock(return_value=None)
    client.set     = AsyncMock(return_value=True)
    client.delete  = AsyncMock(return_value=1)
    client.ping    = AsyncMock(return_value=True)
    client.aclose  = AsyncMock(return_value=None)
    return client


# =============================================================================
# SAMPLE TRADE DATA
# =============================================================================

@pytest.fixture
def sample_trade_dict() -> dict:
    """A valid trade dictionary matching the Trade ORM model."""
    return {
        "asset":        "EUR/USD",    # ALWAYS 'asset' — never 'symbol'
        "direction":    "call",
        "stake_amount": Decimal("1.00"),
        "duration":     60,
        "status":       "pending",   # STRICT status
        "profit_loss":  None,
        "is_simulated": False,
        "is_replay":    False,
        "created_at":   datetime.utcnow(),
        "updated_at":   datetime.utcnow(),
    }


@pytest.fixture
def sample_completed_trades_df():
    """
    A pandas DataFrame of 50 realistic completed trade records.
    Mimics what load_completed_trades() returns from the DB.
    """
    import pandas as pd
    import numpy as np

    rng = np.random.default_rng(seed=42)
    n = 50

    statuses = rng.choice(["won", "lost", "tie"], size=n, p=[0.55, 0.40, 0.05])
    stakes   = rng.uniform(1.0, 5.0, size=n).round(2)
    pl = []
    for i, s in enumerate(statuses):
        if s == "won":
            pl.append(round(float(stakes[i]) * 0.82, 4))
        elif s == "lost":
            pl.append(round(-float(stakes[i]), 4))
        else:
            pl.append(0.0)

    assets = rng.choice(["EUR/USD", "GBP/USD", "XAU/USD", "BTC/USD"], size=n)
    hours  = rng.integers(0, 24, size=n)

    base_time = datetime(2024, 1, 1, 9, 0, 0)
    timestamps = [
        base_time + pd.Timedelta(hours=int(i * 2.5))
        for i in range(n)
    ]

    df = pd.DataFrame({
        "id":           range(1, n + 1),
        "asset":        assets,              # ALWAYS 'asset'
        "direction":    rng.choice(["call", "put"], size=n),
        "stake_amount": stakes,
        "profit_loss":  pl,
        "status":       statuses,            # STRICT statuses
        "created_at":   timestamps,
        "is_simulated": [False] * n,
        "is_replay":    [False] * n,
        "hour":         hours,
        "day_of_week":  rng.integers(0, 7, size=n),
        "is_win":       [1 if s == "won" else 0 for s in statuses],
    })
    df["created_at"] = pd.to_datetime(df["created_at"])
    return df


# =============================================================================
# SAMPLE REDIS COMMAND PAYLOADS
# =============================================================================

@pytest.fixture
def payload_start_replay() -> str:
    return json.dumps({
        "command":     "start_replay",
        "session_id":  1,
        "strategy_id": 2,
        "asset":       "EUR/USD",
        "timeframe":   "5m",
        "start_date":  "2024-01-01",
        "end_date":    "2024-03-01",
    })


@pytest.fixture
def payload_execute_trade() -> str:
    return json.dumps({
        "command":          "execute_trade",
        "trade_id":         42,
        "asset":            "EUR/USD",    # ALWAYS 'asset'
        "direction":        "call",
        "stake_amount":     1.50,
        "duration":         60,
        "broker_account_id": None,
    })


@pytest.fixture
def payload_simulate_trade() -> str:
    return json.dumps({
        "command":      "simulate_trade",
        "trade_id":     7,
        "asset":        "GBP/USD",
        "direction":    "put",
        "stake_amount": 2.00,
        "duration":     120,
    })


@pytest.fixture
def payload_update_base_stake() -> str:
    return json.dumps({
        "command":   "update_base_stake",
        "new_stake": 2.50,
        "user_id":   1,
    })


@pytest.fixture
def payload_run_ml() -> str:
    return json.dumps({
        "command": "run_ml_analysis",
        "user_id": 1,
        "force":   True,
    })


@pytest.fixture
def payload_unknown_command() -> str:
    return json.dumps({"command": "destroy_world"})


@pytest.fixture
def payload_invalid_json() -> str:
    return "{ this is not valid JSON !!!"


@pytest.fixture
def payload_missing_command() -> str:
    return json.dumps({"action": "start_replay"})
