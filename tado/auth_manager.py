import json
import os
import time

import requests

from tado_config import CLIENT_ID, TOKEN_FILE, require_config


TOKEN_URL = "https://login.tado.com/oauth2/token"
DEVICE_AUTHORIZE_URL = "https://login.tado.com/oauth2/device_authorize"
DEBUG = os.environ.get("DEBUG_AUTH", "0") == "1"


def save_tokens(data):
    if "expires_in" in data:
        data["expires_at"] = time.time() + int(data["expires_in"])

    token_dir = os.path.dirname(TOKEN_FILE)
    if token_dir:
        os.makedirs(token_dir, exist_ok=True)

    temp_file = f"{TOKEN_FILE}.tmp"
    with open(temp_file, "w", encoding="utf-8") as handle:
        json.dump(data, handle)
    os.replace(temp_file, TOKEN_FILE)


def load_tokens():
    if not os.path.exists(TOKEN_FILE):
        return None

    with open(TOKEN_FILE, "r", encoding="utf-8") as handle:
        return json.load(handle)


def device_flow_login(verbose=False):
    require_config("CLIENT_ID")

    res = requests.post(
        DEVICE_AUTHORIZE_URL,
        params={"client_id": CLIENT_ID, "scope": "offline_access"},
        timeout=20,
    )
    res.raise_for_status()
    auth_data = res.json()

    if verbose:
        print("Open this URL in your browser and log in:")
        print(auth_data["verification_uri_complete"])

    device_code = auth_data["device_code"]
    interval = int(auth_data.get("interval", 5))
    expires_in = int(auth_data["expires_in"])

    for _ in range(expires_in // interval):
        time.sleep(interval)
        poll = requests.post(
            TOKEN_URL,
            params={
                "client_id": CLIENT_ID,
                "device_code": device_code,
                "grant_type": "urn:ietf:params:oauth:grant-type:device_code",
            },
            timeout=20,
        )

        if poll.status_code == 200:
            tokens = poll.json()
            save_tokens(tokens)
            if verbose or DEBUG:
                print(f"Login successful. Tokens saved to {TOKEN_FILE}.")
            return tokens

        if poll.status_code != 400:
            raise RuntimeError(f"Tado login failed: {poll.text}")

    raise RuntimeError("Tado login timed out.")


def refresh_access_token():
    require_config("CLIENT_ID")
    tokens = load_tokens()
    if not tokens or "refresh_token" not in tokens:
        raise RuntimeError("Missing refresh token. Run device_flow_login() first.")

    if DEBUG:
        print("Refreshing Tado access token...")

    res = requests.post(
        TOKEN_URL,
        params={
            "client_id": CLIENT_ID,
            "grant_type": "refresh_token",
            "refresh_token": tokens["refresh_token"],
        },
        timeout=20,
    )

    if res.status_code != 200:
        raise RuntimeError(f"Token refresh failed: {res.text}")

    new_tokens = res.json()
    save_tokens(new_tokens)

    if DEBUG:
        expires_in = int(new_tokens.get("expires_in", 0))
        print(f"New access token obtained. Valid for {expires_in // 60} minutes.")

    return new_tokens["access_token"]


def get_valid_token():
    tokens = load_tokens()
    if not tokens:
        raise RuntimeError("No tokens.json found. Run device_flow_login() first.")

    expires_at = tokens.get("expires_at")
    if expires_at:
        remaining = float(expires_at) - time.time()
        if remaining > 10:
            return tokens["access_token"]

    return refresh_access_token()


if __name__ == "__main__":
    device_flow_login(verbose=True)

