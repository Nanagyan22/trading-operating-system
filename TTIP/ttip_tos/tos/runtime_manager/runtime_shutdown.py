from __future__ import annotations


class RuntimeShutdown:

    def shutdown(self, runtime):

        runtime.active = False

        if runtime.worker is not None:
            runtime.worker.stop()

        if runtime.executor is not None:
            try:
                import asyncio
                asyncio.run(runtime.executor.disconnect())
            except Exception:
                pass

        return True
