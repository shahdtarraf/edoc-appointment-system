"""Shared-token gate, request size limit, and a light per-IP rate limit.

The shared token must come from the environment, never from Git.
/health stays unauthenticated so Render can probe liveness.

This is a pure ASGI middleware so POST /recommend keeps its JSON body.
Starlette BaseHTTPMiddleware can swallow the body and FastAPI then returns 422.
"""

from __future__ import annotations

import os
import time
from collections import defaultdict, deque

from starlette.responses import JSONResponse

MAX_BODY_BYTES = 8192
RATE_LIMIT_WINDOW_SEC = 60
RATE_LIMIT_MAX = 30
_hits: dict[str, deque[float]] = defaultdict(deque)


def required_token() -> str:
    return (os.environ.get("AI_SERVICE_TOKEN") or "").strip()


def token_configured() -> bool:
    return required_token() != ""


def extract_token_from_headers(headers: dict[str, str]) -> str:
    header = headers.get("x-ai-service-token", "")
    if header.strip():
        return header.strip()
    auth = headers.get("authorization", "")
    if auth.lower().startswith("bearer "):
        return auth[7:].strip()
    return ""


def extract_token(request) -> str:
    header = request.headers.get("x-ai-service-token", "")
    if header.strip():
        return header.strip()
    auth = request.headers.get("authorization", "")
    if auth.lower().startswith("bearer "):
        return auth[7:].strip()
    return ""


def tokens_match(provided: str) -> bool:
    expected = required_token()
    if expected == "" or provided == "":
        return False
    if len(expected) != len(provided):
        return False
    result = 0
    for left, right in zip(expected.encode("utf-8"), provided.encode("utf-8")):
        result |= left ^ right
    return result == 0


def rate_limited(ip: str) -> bool:
    now = time.time()
    bucket = _hits[ip]
    while bucket and now - bucket[0] > RATE_LIMIT_WINDOW_SEC:
        bucket.popleft()
    if len(bucket) >= RATE_LIMIT_MAX:
        return True
    bucket.append(now)
    return False


def _scope_headers(scope: dict) -> dict[str, str]:
    out: dict[str, str] = {}
    for key, value in scope.get("headers") or []:
        out[key.decode("latin-1").lower()] = value.decode("latin-1")
    return out


class RecommendGuardMiddleware:
    def __init__(self, app):
        self.app = app

    async def __call__(self, scope, receive, send):
        if scope.get("type") != "http":
            await self.app(scope, receive, send)
            return
        if scope.get("path") != "/recommend":
            await self.app(scope, receive, send)
            return

        headers = _scope_headers(scope)
        length = headers.get("content-length")
        if length is not None:
            try:
                if int(length) > MAX_BODY_BYTES:
                    await JSONResponse({"detail": "Request too large"}, status_code=413)(
                        scope, receive, send
                    )
                    return
            except ValueError:
                await JSONResponse({"detail": "Invalid content length"}, status_code=400)(
                    scope, receive, send
                )
                return

        if not token_configured():
            await JSONResponse(
                {"detail": "Recommendation service is not configured"},
                status_code=503,
            )(scope, receive, send)
            return
        if not tokens_match(extract_token_from_headers(headers)):
            await JSONResponse({"detail": "Unauthorized"}, status_code=401)(scope, receive, send)
            return

        client = scope.get("client")
        client_ip = client[0] if client else "unknown"
        if rate_limited(client_ip):
            await JSONResponse({"detail": "Too many requests"}, status_code=429)(
                scope, receive, send
            )
            return

        await self.app(scope, receive, send)
