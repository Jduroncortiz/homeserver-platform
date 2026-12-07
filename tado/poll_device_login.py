#!/usr/bin/env python3
import json
import sys

import requests

from auth_manager import TOKEN_URL, save_tokens
from tado_config import CLIENT_ID, require_config


def main():
    require_config("CLIENT_ID")
    if len(sys.argv) < 2 or not sys.argv[1].strip():
        print(json.dumps({"ok": False, "error": "Missing device code"}))
        return 1

    device_code = sys.argv[1].strip()
    response = requests.post(
        TOKEN_URL,
        params={
            "client_id": CLIENT_ID,
            "device_code": device_code,
            "grant_type": "urn:ietf:params:oauth:grant-type:device_code",
        },
        timeout=20,
    )

    if response.status_code == 200:
        tokens = response.json()
        save_tokens(tokens)
        print(json.dumps({"ok": True, "status": "authorized"}))
        return 0

    try:
        data = response.json()
    except Exception:
        data = {"error": response.text}

    error = data.get("error") or response.text
    if error in {"authorization_pending", "slow_down"}:
        print(json.dumps({"ok": True, "status": error}))
        return 0

    print(json.dumps({
        "ok": False,
        "status": "failed",
        "error": error,
        "details": data.get("error_description") or response.text,
    }))
    return 1


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as exc:
        print(json.dumps({"ok": False, "error": str(exc)}))
        sys.exit(1)
