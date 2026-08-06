from __future__ import annotations

from .account_runtime import AccountRuntime
from .runtime_request import RuntimeRequest


class RuntimeProcessor:

    def process(
        self,
        runtime: AccountRuntime,
        request: RuntimeRequest,
    ):

        runtime.state = None

        runtime.touch()

        print("=" * 80)
        print("ACCOUNT RUNTIME")
        print("=" * 80)
        print(f"Account : {runtime.account_id}")
        print(f"Pair    : {request.signal.pair}")
        print(f"Source  : {request.source}")
        print()

        return True
