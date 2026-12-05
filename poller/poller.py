#!/usr/bin/env python3
"""Forward mock-server messages to the Laravel CRM webhook."""

import argparse
import logging
import os
import sys
import time
from typing import Any
from urllib.parse import urljoin

import requests

MOCK_BASE_URL = "https://mwhk-simulation.omts.in"
WEBHOOK_TOKEN = os.getenv("WEBHOOK_TOKEN", "secret123")
POLL_SECONDS = 2
TIMEOUT_SECONDS = 20


def parse_messages(payload: Any) -> list[Any]:
    """Accept the common list and wrapped-list response shapes from the mock service."""
    if isinstance(payload, list):
        return payload
    if isinstance(payload, dict):
        for key in ("messages", "data", "pending"):
            if isinstance(payload.get(key), list):
                return payload[key]
    raise ValueError("Unexpected response from /messages/pending: expected a message list")


def run(token: str, target: str) -> None:
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(message)s")
    mock = requests.Session()
    mock.headers.update({"X-Api-Key": token, "Accept": "application/json"})
    webhook = requests.Session()
    webhook.headers.update({"X-Webhook-Token": WEBHOOK_TOKEN, "Accept": "application/json", "Content-Type": "application/json"})
    pending_url = urljoin(MOCK_BASE_URL.rstrip("/") + "/", "messages/pending")
    target_url = urljoin(target.rstrip("/") + "/", "api/webhook")
    logging.info("Polling %s and forwarding to %s", pending_url, target_url)

    while True:
        try:
            response = mock.get(pending_url, timeout=TIMEOUT_SECONDS)
            response.raise_for_status()
            for message in parse_messages(response.json()):
                if not isinstance(message, dict):
                    logging.warning("Skipping non-object message payload")
                    continue
                # Pass each payload through unchanged as requested by the workshop API.
                forwarded = webhook.post(target_url, json=message, timeout=TIMEOUT_SECONDS)
                if forwarded.ok:
                    logging.info("Forwarded inbound message for sender %s", message.get("sender_id", "unknown"))
                else:
                    logging.error("Webhook returned HTTP %s: %s", forwarded.status_code, forwarded.text[:300])
        except (requests.RequestException, ValueError) as exc:
            logging.error("Poll failed: %s", exc)
        time.sleep(POLL_SECONDS)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--token", required=True, help="Assigned mock-server API token")
    parser.add_argument("--target", required=True, help="Laravel base URL, e.g. http://localhost:8000")
    args = parser.parse_args()
    if not args.token.strip():
        parser.error("--token cannot be empty")
    run(args.token.strip(), args.target.strip())
    return 0


if __name__ == "__main__":
    sys.exit(main())
