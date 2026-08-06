import sys
from pathlib import Path


def bootstrap() -> None:

    analytics_root = (
        Path(__file__).resolve().parents[3]
        / "ttip_analytics"
    )

    analytics_root = str(analytics_root)

    if analytics_root not in sys.path:
        sys.path.insert(0, analytics_root)
