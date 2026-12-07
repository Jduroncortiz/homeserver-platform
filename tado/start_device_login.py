#!/usr/bin/env python3
import json
import sys

import requests

from auth_manager import DEVICE_AUTHORIZE_URL
from tado_config import CLIENT_ID, require_config


def main():
    require_config("CLIENT_ID")
    response = requests.post(
        DEVICE_AUTHORIZE_URL,
        params={"client_id": CLIENT_ID, "scope": "offline_access"},
        timeout=20,
    )
    if not response.ok:
        print(json.dumps({"ok": False, "error": response.text}))
        return 1

    data = response.json()
    print(json.dumps({
        "ok": True,
        "device_code": data.get("device_code"),
        "user_code": data.get("user_code"),
        "verification_uri": data.get("verification_uri"),
        "verification_uri_complete": data.get("verification_uri_complete"),
        "expires_in": data.get("expires_in"),
        "interval": data.get("interval", 5),
    }))
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as exc:
        print(json.dumps({"ok": False, "error": str(exc)}))
        sys.exit(1)
