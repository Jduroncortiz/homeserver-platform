#!/usr/bin/env python3
import json
import os
import sys
import time
from datetime import datetime, timezone

from auth_manager import get_valid_token, load_tokens
from get_dashboard_data import _get_json, _round
from tado_config import CLIENT_ID, DOTENV_FILE, HOME_ID, LEGACY_CONFIG_FILE, TOKEN_FILE, ZONE_ID, ZONE_NAME


def _present(value):
    return bool(str(value or "").strip())


def _iso_from_epoch(value):
    if not value:
        return None
    try:
        return datetime.fromtimestamp(float(value), tz=timezone.utc).isoformat()
    except Exception:
        return None


def _token_status(tokens):
    expires_at = tokens.get("expires_at") if isinstance(tokens, dict) else None
    expires_in = None
    if expires_at:
        try:
            expires_in = int(float(expires_at) - time.time())
        except Exception:
            expires_in = None

    return {
        "tokenFile": TOKEN_FILE,
        "tokenFileExists": os.path.exists(TOKEN_FILE),
        "hasAccessToken": _present((tokens or {}).get("access_token")),
        "hasRefreshToken": _present((tokens or {}).get("refresh_token")),
        "expiresAt": _iso_from_epoch(expires_at),
        "expiresInSeconds": expires_in,
        "scope": (tokens or {}).get("scope"),
        "tokenType": (tokens or {}).get("token_type"),
        "userId": (tokens or {}).get("userId"),
    }


def _summarize_zones(zones):
    summary = []
    for zone in zones or []:
        summary.append({
            "id": zone.get("id"),
            "name": zone.get("name"),
            "type": zone.get("type"),
        })
    return summary


def _normalize(zone_state, weather):
    points = (zone_state or {}).get("sensorDataPoints", {})
    inside = points.get("insideTemperature", {})
    humidity = points.get("humidity", {})
    outside = (weather or {}).get("outsideTemperature", {})
    solar = (weather or {}).get("solarIntensity", {})
    weather_state = (weather or {}).get("weatherState") or {}
    return {
        "tempInt": _round(inside.get("celsius")),
        "humInt": _round(humidity.get("percentage")),
        "tempExt": _round(outside.get("celsius")),
        "intExt": _round(solar.get("percentage")),
        "solarIntensity": _round(solar.get("percentage")),
        "weather": weather_state.get("value"),
        "tempIntTimestamp": inside.get("timestamp"),
        "humIntTimestamp": humidity.get("timestamp"),
        "tempExtTimestamp": outside.get("timestamp"),
        "intExtTimestamp": solar.get("timestamp"),
        "weatherTimestamp": weather_state.get("timestamp"),
    }


def main():
    started = time.time()
    status = {
        "ok": False,
        "checkedAt": datetime.now(timezone.utc).isoformat(),
        "config": {
            "configFile": LEGACY_CONFIG_FILE,
            "configFileExists": os.path.exists(LEGACY_CONFIG_FILE),
            "dotenvFile": DOTENV_FILE,
            "hasClientId": _present(CLIENT_ID),
            "clientIdSource": "configured" if _present(os.environ.get("TADO_CLIENT_ID")) or os.path.exists(LEGACY_CONFIG_FILE) else "built-in default",
            "hasHomeId": _present(HOME_ID),
            "hasZoneId": _present(ZONE_ID),
            "zoneName": ZONE_NAME or None,
        },
        "token": None,
        "tokenRefreshed": False,
        "resolvedHomeId": None,
        "resolvedZoneId": None,
        "resolvedZoneName": None,
        "dashboardData": None,
        "apiResponses": {},
        "error": None,
        "durationMs": None,
    }

    try:
        tokens_before = load_tokens() or {}
        status["token"] = _token_status(tokens_before)
    except Exception as exc:
        status["error"] = f"Unable to read tokens: {exc}"
        status["durationMs"] = int((time.time() - started) * 1000)
        print(json.dumps(status, indent=2))
        return 1

    missing = [
        name
        for name, present in {
            "CLIENT_ID": status["config"]["hasClientId"],
            "refresh_token": status["token"]["hasRefreshToken"],
        }.items()
        if not present
    ]
    if missing:
        status["error"] = "Missing: " + ", ".join(missing)
        status["durationMs"] = int((time.time() - started) * 1000)
        print(json.dumps(status, indent=2))
        return 1

    try:
        # This validates token refresh before making API calls.
        get_valid_token()
        tokens_after_token_check = load_tokens() or {}
        status["tokenRefreshed"] = (
            tokens_before.get("access_token") != tokens_after_token_check.get("access_token")
            or tokens_before.get("refresh_token") != tokens_after_token_check.get("refresh_token")
        )
        status["token"] = _token_status(tokens_after_token_check)

        me = _get_json("/me")
        homes = me.get("homes") or []
        if HOME_ID:
            home_id = str(HOME_ID)
        elif homes:
            home_id = str(homes[0]["id"])
        else:
            raise RuntimeError("Tado account has no homes in /api/v2/me response")

        zones = _get_json(f"/homes/{home_id}/zones")
        if ZONE_ID:
            zone_id = str(ZONE_ID)
            zone = next((item for item in zones if str(item.get("id")) == zone_id), None)
        elif ZONE_NAME:
            zone = next((item for item in zones if item.get("name", "").strip().lower() == ZONE_NAME.strip().lower()), None)
            if not zone:
                raise RuntimeError(f"Tado zone named '{ZONE_NAME}' was not found")
            zone_id = str(zone["id"])
        elif zones:
            zone = zones[0]
            zone_id = str(zone["id"])
        else:
            raise RuntimeError(f"Tado home {home_id} has no zones")

        zone_state = _get_json(f"/homes/{home_id}/zones/{zone_id}/state")
        weather = _get_json(f"/homes/{home_id}/weather")

        status["resolvedHomeId"] = home_id
        status["resolvedZoneId"] = zone_id
        status["resolvedZoneName"] = (zone or {}).get("name")
        status["dashboardData"] = _normalize(zone_state, weather)
        status["apiResponses"] = {
            "meSummary": {
                "homes": [{"id": home.get("id"), "name": home.get("name")} for home in homes],
            },
            "zonesSummary": _summarize_zones(zones),
            "zoneState": zone_state,
            "weather": weather,
        }
        status["ok"] = True
        status["durationMs"] = int((time.time() - started) * 1000)
        print(json.dumps(status, indent=2))
        return 0
    except Exception as exc:
        status["error"] = str(exc)
        status["durationMs"] = int((time.time() - started) * 1000)
        print(json.dumps(status, indent=2))
        return 1


if __name__ == "__main__":
    sys.exit(main())
