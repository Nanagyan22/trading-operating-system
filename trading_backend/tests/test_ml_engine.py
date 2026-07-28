# =============================================================================
# tests/test_ml_engine.py
# Tests for metrics calculation, ISRE, and recommendation logic
# =============================================================================

from __future__ import annotations

import pytest
import numpy as np
import pandas as pd
from decimal import Decimal
from unittest.mock import AsyncMock, patch

from ml_engine import (
    MetricsCalculator,
    ISRE,
    TradingMetrics,
    ISREResult,
    MIN_STAKE_ABSOLUTE,
    MAX_STAKE_ABSOLUTE,
    PAYOUT_RATE,
)


# =============================================================================
# METRICS CALCULATOR TESTS
# =============================================================================

class TestMetricsCalculator:

    def test_empty_dataframe_returns_zero_metrics(self):
        df = pd.DataFrame()
        metrics = MetricsCalculator.compute(df, user_id=1, base_stake=1.0)
        assert metrics.trade_count == 0
        assert metrics.win_rate == 0.0
        assert metrics.max_drawdown == 0.0

    def test_win_rate_calculation(self, sample_completed_trades_df):
        df = sample_completed_trades_df
        metrics = MetricsCalculator.compute(df, user_id=1, base_stake=1.0)
        expected_wr = len(df[df["status"] == "won"]) / len(df)
        assert metrics.win_rate == pytest.approx(expected_wr, abs=0.001)

    def test_win_rate_range(self, sample_completed_trades_df):
        """Win rate must always be between 0.0 and 1.0."""
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        assert 0.0 <= metrics.win_rate <= 1.0

    def test_loss_rate_range(self, sample_completed_trades_df):
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        assert 0.0 <= metrics.loss_rate <= 1.0

    def test_rates_sum_to_one(self, sample_completed_trades_df):
        """win_rate + loss_rate + tie_rate must sum to 1.0."""
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        total = metrics.win_rate + metrics.loss_rate + metrics.tie_rate
        assert total == pytest.approx(1.0, abs=0.001)

    def test_max_drawdown_is_non_negative(self, sample_completed_trades_df):
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        assert metrics.max_drawdown >= 0.0

    def test_volatility_is_non_negative(self, sample_completed_trades_df):
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        assert metrics.volatility >= 0.0

    def test_trade_count_matches_dataframe(self, sample_completed_trades_df):
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        assert metrics.trade_count == len(sample_completed_trades_df)

    def test_streak_is_integer(self, sample_completed_trades_df):
        metrics = MetricsCalculator.compute(
            sample_completed_trades_df, user_id=1, base_stake=1.0
        )
        assert isinstance(metrics.current_streak, int)
        assert
