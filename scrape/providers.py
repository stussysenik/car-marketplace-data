"""Provider boundary for live listing sources.

Providers are deliberately disabled until credentials and access terms are
configured. Adapters return normalized listing dictionaries consumed by the
existing SQLite upsert path.
"""

from dataclasses import dataclass
from typing import Iterable, Protocol


def source_key(name: str) -> str:
    value = "-".join(name.lower().strip().split())
    return "".join(char if char.isalnum() or char == "-" else "-" for char in value).strip("-") or "unknown"


@dataclass(frozen=True)
class ProviderStatus:
    source_key: str
    name: str
    enabled: bool
    reason: str


class ListingProvider(Protocol):
    source_key: str
    name: str

    def status(self) -> ProviderStatus: ...

    def discover(self, *, country: str, region: str | None = None) -> Iterable[dict]: ...


@dataclass
class DisabledProvider:
    name: str
    reason: str = "credentials not configured"

    @property
    def source_key(self) -> str:
        return source_key(self.name)

    def status(self) -> ProviderStatus:
        return ProviderStatus(self.source_key, self.name, False, self.reason)

    def discover(self, *, country: str, region: str | None = None) -> Iterable[dict]:
        return ()


PROVIDERS = (
    DisabledProvider("mobile.de"),
    DisabledProvider("autoscout24"),
)
