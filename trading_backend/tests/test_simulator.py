# =============================================================================
# tests/test_simulator.py
# Tests for price feed, outcome calculation, slippage, and P&L logic
# =============================================================================

from __future__ import annotations

import pytest
from decimal import Decimal
from unittest.mock import AsyncMock, MagicMock, patch

from simulator import (
    calculate_outcome,
    apply_slippage,
    TradeOutcome,
    AssetSymbolMapper,
    PriceSnapshot,
    PAYOUT_RATE,
)


# =============================================================================
# OUTCOME CALCULATOR TESTS
# =============================================================================

class TestCalculateOutcome:
    """
    Test all branches of calculate_outcome().
    The function must return STRICT statuses: won | lost | tie
    """

    def test_call_wins_when_price_goes_up(self):
        outcome, pl = calculate_outcome(
            direction="call",
            entry_price=1.1000,
            exit_price=1.1050,    # Price went up ✅
            stake_amount=1.0,
        )
        assert outcome == TradeOutcome.WON
        assert pl > 0
        assert float(pl) == pytest.approx(1.0 * PAYOUT_RATE, abs=0.001)

    def test_call_loses_when_price_goes_down(self):
        outcome, pl = calculate_outcome(
            direction="call",
            entry_price=1.1000,
            exit_price=1.0950,    # Price went down ❌
            stake_amount=1.0,
        )
        assert outcome == TradeOutcome.LOST
        assert pl == Decimal("-1.0000")

    def test_put_wins_when_price_goes_down(self):
        outcome, pl = calculate_outcome(
            direction="put",
            entry_price=1.1000,
            exit_price=1.0950,    # Price went down ✅ for PUT
            stake_amount=1.0,
        )
        assert outcome == TradeOutcome.WON
        assert pl > 0

    def test_put_loses_when_price_goes_up(self):
        outcome, pl = calculate_outcome(
            direction="put",
            entry_price=1.1000,
            exit_price=1.1050,    # Price went up ❌ for PUT
            stake_amount=1.0,
        )
        assert outcome == TradeOutcome.LOST
        assert pl < 0

    def test_tie_when_price_barely_moves(self):
        """Price movement below TIE_THRESHOLD_PCT must result in tie."""
        outcome, pl = calculate_outcome(
            direction="call",
            entry_price=1.10000,
            exit_price=1.10001,   # 0.0009% move — below threshold
            stake_amount=1.0,
            tie_threshold_pct=0.0001,  # 0.01% threshold
        )
        assert outcome == TradeOutcome.TIE
        assert pl == Decimal("0.0000")

    def test_buy_direction_treated_as_call(self):
        """'buy' direction is equivalent to 'call'."""
        outcome_call, _ = calculate_outcome("call", 1.1, 1.2, 1.0)
        outcome_buy, _  = calculate_outcome("buy",  1.1, 1.2, 1.0)
        assert outcome_call == outcome_buy == TradeOutcome.WON

    def test_sell_direction_treated_as_put(self):
        """'sell' direction is equivalent to 'put'."""
        outcome_put, _  = calculate_outcome("put",  1.1, 1.0, 1.0)
        outcome_sell, _ = calculate_outcome("sell", 1.1, 1.0, 1.0)
        assert outcome_put == outcome_sell == TradeOutcome.WON

    def test_up_direction_treated_as_call(self):
        outcome, _ = calculate_outcome("up", 1.0, 1.1, 1.0)
        assert outcome == TradeOutcome.WON

    def test_down_direction_treated_as_put(self):
        outcome, _ = calculate_outcome("down", 1.1, 1.0, 1.0)
        assert outcome == TradeOutcome.WON

    def test_zero_entry_price_returns_loss(self):
        """Zero entry price must gracefully return LOST."""
        outcome, pl = calculate_outcome("call", 0.0, 1.1, 1.0)
        assert outcome == TradeOutcome.LOST

    def test_pl_uses_payout_rate(self):
        """Winning P&L must equal stake * PAYOUT_RATE."""
        stake = 10.0
        outcome, pl = calculate_outcome("call", 1.0, 2.0, stake)
        assert outcome == TradeOutcome.WON
        expected = round(stake * PAYOUT_RATE, 4)
        assert float(pl) == pytest.approx(expected, abs=0.001)

    def test_pl_is_negative_stake_on_loss(self):
        """Losing P&L must equal exactly -stake_amount."""
        stake = 5.0
        outcome, pl = calculate_outcome("call", 2.0, 1.0, stake)
        assert outcome == TradeOutcome.LOST
        assert float(pl) == pytest.approx(-stake, abs=0.001)

    def test_outcome_values_match_strict_statuses(self):
        """
        CRITICAL: Outcome enum values must match DB strict status strings.
        These are what get written to the 'status' column.
        """
        assert TradeOutcome.WON.value  == "won"
        assert TradeOutcome.LOST.value == "lost"
        assert TradeOutcome.TIE.value  == "tie"


# =============================================================================
# SLIPPAGE TESTS
# =============================================================================

class TestApplySlippage:

    def test_call_entry_is_slightly_higher(self):
        """CALL slippage = slightly higher entry (ask price simulation)."""
        base = 1.1000
        slipped = apply_slippage(base, "call")
        assert slipped >= base  # Must be >= original

    def test_put_entry_is_slightly_lower(self):
        """PUT slippage = slightly lower entry (bid price simulation)."""
        base = 1.1000
        slipped = apply_slippage(base, "put")
        assert slipped <= base  # Must be <= original

    def test_slippage_is_small(self):
        """Slippage must be less than 1% of price."""
        base = 1.1000
        slipped = apply_slippage(base, "call")
        assert abs(slipped - base) / base < 0.01

    def test_zero_price_slippage(self):
        """Zero price must not cause division by zero."""
        result = apply_slippage(0.0, "call")
        assert result == 0.0


# =============================================================================
# ASSET SYMBOL MAPPER TESTS
# =============================================================================

class TestAssetSymbolMapper:

    def test_eurusd_maps_to_twelve_data(self):
        symbol = AssetSymbolMapper.to_twelve_data("EUR/USD")
        assert symbol == "EUR/USD"

    def test_eurusd_maps_to_yahoo(self):
        ticker = AssetSymbolMapper.to_yahoo_finance("EUR/USD")
        assert ticker == "EURUSD=X"

    def test_btcusd_maps_to_yahoo(self):
        ticker = AssetSymbolMapper.to_yahoo_finance("BTC/USD")
        assert ticker == "BTC-USD"

    def test_xauusd_maps_to_yahoo(self):
        ticker = AssetSymbolMapper.to_yahoo_finance("XAU/USD")
        assert ticker == "GC=F"

    def test_unknown_asset_returns_none(self):
        result = AssetSymbolMapper.to_twelve_data("UNKNOWN/ASSET")
        assert result is None

    def test_otc_asset_maps_to_real_data(self):
        """OTC assets should map to their real (non-OTC) data source."""
        ticker = AssetSymbolMapper.to_yahoo_finance("EUR/USD (OTC)")
        assert ticker == "EURUSD=X"

    def test_all_mapped_assets_use_asset_naming(self):
        """
        CRITICAL: All asset keys in mapper must use 'asset' naming
        (slash-separated like EUR/USD), never symbol naming (EURUSD).
        """
        for key in AssetSymbolMapper.TWELVE_DATA.keys():
            assert "/" in key or key in ("US30", "NAS100", "SPX500"), \
                f"Asset key '{key}' must use slash format like 'EUR/USD'"
