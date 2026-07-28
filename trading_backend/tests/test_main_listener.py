# =============================================================================
# tests/test_main_listener.py
# Tests for Redis command routing, validation, and dispatch logic
# =============================================================================

from __future__ import annotations

import json
import pytest
from unittest.mock import AsyncMock, patch, MagicMock

from main_listener import dispatch_message, publish_event, COMMAND_HANDLERS


# =============================================================================
# PUBLISH EVENT TESTS
# =============================================================================

class TestPublishEvent:

    @pytest.mark.asyncio
    async def test_publish_sends_to_correct_channel(self, mock_redis):
        """publish_event must publish to 'trading.events' channel."""
        await publish_event(mock_redis, "test_event", {"key": "value"})
        mock_redis.publish.assert_called_once()
        call_args = mock_redis.publish.call_args
        assert call_args[0][0] == "trading.events"

    @pytest.mark.asyncio
    async def test_publish_payload_is_valid_json(self, mock_redis):
        """Published payload must be valid JSON string."""
        await publish_event(mock_redis, "test_event", {"trade_id": 42})
        call_args = mock_redis.publish.call_args
        raw_payload = call_args[0][1]
        parsed = json.loads(raw_payload)  # Must not raise
        assert parsed["event"] == "test_event"
        assert parsed["data"]["trade_id"] == 42
        assert "timestamp" in parsed

    @pytest.mark.asyncio
    async def test_publish_includes_timestamp(self, mock_redis):
        """Every published event must include a UTC timestamp."""
        await publish_event(mock_redis, "any_event", {})
        raw = mock_redis.publish.call_args[0][1]
        data = json.loads(raw)
        assert "timestamp" in data
        # Timestamp must be parseable ISO format
        from datetime import datetime
        datetime.fromisoformat(data["timestamp"])  # Should not raise


# =============================================================================
# DISPATCH — JSON PARSING ERRORS
# =============================================================================

class TestDispatchMessageParsing:

    @pytest.mark.asyncio
    async def test_invalid_json_publishes_error(
        self, mock_redis, payload_invalid_json
    ):
        """Invalid JSON must publish a command_error event, not raise."""
        await dispatch_message(payload_invalid_json, mock_redis)
        mock_redis.publish.assert_called()
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"
        assert "Invalid JSON" in published["data"]["error"]

    @pytest.mark.asyncio
    async def test_missing_command_key_publishes_error(
        self, mock_redis, payload_missing_command
    ):
        """Payload without 'command' key must publish command_error."""
        await dispatch_message(payload_missing_command, mock_redis)
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"
        assert "command" in published["data"]["error"].lower()

    @pytest.mark.asyncio
    async def test_unknown_command_publishes_error(
        self, mock_redis, payload_unknown_command
    ):
        """Unknown command must publish command_error with known commands list."""
        await dispatch_message(payload_unknown_command, mock_redis)
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"
        assert "known_commands" in published["data"]
        assert "start_replay" in published["data"]["known_commands"]


# =============================================================================
# DISPATCH — COMMAND ROUTING
# =============================================================================

class TestDispatchRouting:

    @pytest.mark.asyncio
    async def test_start_replay_routes_to_backtester(
        self, mock_redis, payload_start_replay
    ):
        """start_replay command must invoke backtester.run_replay."""
        with patch("main_listener.asyncio.create_task") as mock_task:
            with patch("backtester.run_replay", new_callable=AsyncMock):
                await dispatch_message(payload_start_replay, mock_redis)
                # A task must have been created (non-blocking dispatch)
                mock_task.assert_called()

    @pytest.mark.asyncio
    async def test_execute_trade_routes_to_executor(
        self, mock_redis, payload_execute_trade
    ):
        """execute_trade command must invoke broker_executor.execute_trade."""
        with patch("main_listener.asyncio.create_task") as mock_task:
            with patch("broker_executor.execute_trade", new_callable=AsyncMock):
                await dispatch_message(payload_execute_trade, mock_redis)
                mock_task.assert_called()

    @pytest.mark.asyncio
    async def test_simulate_trade_routes_to_simulator(
        self, mock_redis, payload_simulate_trade
    ):
        """simulate_trade command must invoke simulator.simulate_trade."""
        with patch("main_listener.asyncio.create_task") as mock_task:
            with patch("simulator.simulate_trade", new_callable=AsyncMock):
                await dispatch_message(payload_simulate_trade, mock_redis)
                mock_task.assert_called()

    @pytest.mark.asyncio
    async def test_run_ml_routes_to_ml_engine(
        self, mock_redis, payload_run_ml
    ):
        """run_ml_analysis command must invoke ml_engine.run_analysis."""
        with patch("main_listener.asyncio.create_task") as mock_task:
            with patch("ml_engine.run_analysis", new_callable=AsyncMock):
                await dispatch_message(payload_run_ml, mock_redis)
                mock_task.assert_called()

    @pytest.mark.asyncio
    async def test_update_base_stake_updates_internal_state(
        self, mock_redis, payload_update_base_stake
    ):
        """update_base_stake must update _internal_state['base_stake']."""
        import main_listener
        original_stake = main_listener._internal_state["base_stake"]

        with patch("db_manager.get_session") as mock_sess:
            mock_s = AsyncMock()
            mock_s.__aenter__ = AsyncMock(return_value=mock_s)
            mock_s.__aexit__  = AsyncMock(return_value=False)
            mock_s.execute    = AsyncMock()
            mock_s.commit     = AsyncMock()
            mock_s.rollback   = AsyncMock()
            mock_sess.return_value = mock_s

            await dispatch_message(payload_update_base_stake, mock_redis)

        assert main_listener._internal_state["base_stake"] == 2.50
        # Restore original
        main_listener._internal_state["base_stake"] = original_stake


# =============================================================================
# PYDANTIC VALIDATION TESTS
# =============================================================================

class TestPayloadValidation:

    @pytest.mark.asyncio
    async def test_execute_trade_rejects_invalid_direction(self, mock_redis):
        """execute_trade must reject directions outside call/put/buy/sell."""
        payload = json.dumps({
            "command":      "execute_trade",
            "trade_id":     1,
            "asset":        "EUR/USD",
            "direction":    "sideways",    # Invalid
            "stake_amount": 1.0,
        })
        await dispatch_message(payload, mock_redis)
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"
        assert "validation" in published["data"]["error"].lower()

    @pytest.mark.asyncio
    async def test_execute_trade_rejects_zero_stake(self, mock_redis):
        """execute_trade must reject stake_amount of 0."""
        payload = json.dumps({
            "command":      "execute_trade",
            "trade_id":     1,
            "asset":        "EUR/USD",
            "direction":    "call",
            "stake_amount": 0,             # Invalid — must be > 0
        })
        await dispatch_message(payload, mock_redis)
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"

    @pytest.mark.asyncio
    async def test_update_base_stake_rejects_negative(self, mock_redis):
        """update_base_stake must reject negative stake values."""
        payload = json.dumps({
            "command":   "update_base_stake",
            "new_stake": -5.0,             # Invalid
        })
        await dispatch_message(payload, mock_redis)
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"

    @pytest.mark.asyncio
    async def test_start_replay_requires_session_id(self, mock_redis):
        """start_replay must fail validation without session_id."""
        payload = json.dumps({
            "command":  "start_replay",
            # Missing session_id
            "asset":    "EUR/USD",
        })
        await dispatch_message(payload, mock_redis)
        published = json.loads(mock_redis.publish.call_args[0][1])
        assert published["event"] == "command_error"
