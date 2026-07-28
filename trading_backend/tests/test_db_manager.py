# =============================================================================
# tests/test_db_manager.py
# Tests for ORM models, status validation, and query helpers
# =============================================================================

from __future__ import annotations

import pytest
from datetime import datetime
from decimal import Decimal
from unittest.mock import AsyncMock, MagicMock, patch

from db_manager import (
    Trade,
    ParsedSignal,
    ReplaySession,
    ReplayTrade,
    AiRecommendation,
    StakeRecommendation,
    TradingGoal,
    update_trade_status,
)


# =============================================================================
# ORM MODEL TESTS
# =============================================================================

class TestTradeModel:
    """Validate Trade ORM model field rules."""

    def test_trade_has_asset_field_not_symbol(self):
        """CRITICAL: Trade model must use 'asset', never 'symbol'."""
        trade = Trade()
        assert hasattr(trade, "asset"),  "Trade must have 'asset' field"
        assert not hasattr(trade, "symbol"), "Trade must NOT have 'symbol' field"

    def test_trade_has_correct_money_columns(self):
        """CRITICAL: Money columns must be profit_loss and stake_amount."""
        trade = Trade()
        assert hasattr(trade, "profit_loss"),   "Must have 'profit_loss'"
        assert hasattr(trade, "stake_amount"),  "Must have 'stake_amount'"
        assert not hasattr(trade, "amount"),    "Must NOT have generic 'amount'"
        assert not hasattr(trade, "pnl"),       "Must NOT have 'pnl' alias"

    def test_trade_default_status_is_pending(self):
        """New trades must default to 'pending' status."""
        trade = Trade()
        assert trade.status == "pending"

    def test_trade_repr(self):
        trade = Trade(
            id=1, asset="EUR/USD", direction="call",
            stake_amount=Decimal("1.00"), status="pending"
        )
        r = repr(trade)
        assert "EUR/USD" in r
        assert "pending" in r

    def test_all_strict_statuses_are_valid(self):
        """Verify all strict status values exist as valid strings."""
        STRICT_STATUSES = {"pending", "executing", "won", "lost", "tie", "cancelled", "failed"}
        for status in STRICT_STATUSES:
            trade = Trade(status=status)
            assert trade.status == status, f"Status '{status}' must be assignable"


class TestParsedSignalModel:
    def test_parsed_signal_has_asset_field(self):
        """ParsedSignal must use 'asset', never 'symbol'."""
        sig = ParsedSignal()
        assert hasattr(sig, "asset")
        assert not hasattr(sig, "symbol")

    def test_parsed_signal_defaults(self):
        sig = ParsedSignal()
        assert sig.is_valid == False
        assert sig.was_executed == False


class TestReplayModels:
    def test_replay_trade_has_asset_field(self):
        rt = ReplayTrade()
        assert hasattr(rt, "asset")
        assert not hasattr(rt, "symbol")

    def test_replay_trade_money_columns(self):
        rt = ReplayTrade()
        assert hasattr(rt, "profit_loss")
        assert hasattr(rt, "stake_amount")

    def test_replay_session_has_asset_field(self):
        rs = ReplaySession()
        assert hasattr(rs, "asset")


class TestAiRecommendationModel:
    def test_ai_recommendation_has_asset(self):
        rec = AiRecommendation()
        assert hasattr(rec, "asset")

    def test_stake_recommendation_has_asset(self):
        sr = StakeRecommendation()
        assert hasattr(sr, "asset")
        assert hasattr(sr, "stake_amount") or hasattr(sr, "recommended_stake")


# =============================================================================
# STATUS VALIDATION TESTS
# =============================================================================

class TestUpdateTradeStatus:

    @pytest.mark.asyncio
    async def test_rejects_invalid_status(self):
        """update_trade_status must raise ValueError for invalid statuses."""
        with pytest.raises(ValueError, match="Invalid trade status"):
            await update_trade_status(
                trade_id=1,
                status="winning",  # Invalid — not in strict set
            )

    @pytest.mark.asyncio
    async def test_rejects_symbol_status(self):
        """Must reject any status not in the strict set."""
        invalid_statuses = [
            "open", "closed", "active", "done",
            "complete", "error", "processing", "WIN"
        ]
        for bad_status in invalid_statuses:
            with pytest.raises(ValueError):
                await update_trade_status(trade_id=1, status=bad_status)

    @pytest.mark.asyncio
    async def test_accepts_all_strict_statuses(self):
        """All 7 strict statuses must pass validation (DB call mocked)."""
        strict_statuses = [
            "pending", "executing", "won", "lost",
            "tie", "cancelled", "failed"
        ]
        for status in strict_statuses:
            with patch("db_manager.AsyncSessionFactory") as mock_factory:
                mock_session = AsyncMock()
                mock_session.__aenter__ = AsyncMock(return_value=mock_session)
                mock_session.__aexit__  = AsyncMock(return_value=False)
                mock_session.execute    = AsyncMock(
                    return_value=MagicMock(rowcount=1)
                )
                mock_session.commit  = AsyncMock()
                mock_session.rollback = AsyncMock()
                mock_factory.return_value = mock_session

                # Should not raise
                try:
                    await update_trade_status(trade_id=1, status=status)
                except ValueError:
                    pytest.fail(
                        f"update_trade_status raised ValueError for "
                        f"valid status '{status}'"
                    )
