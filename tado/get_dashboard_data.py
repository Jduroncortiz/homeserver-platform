#!/usr/bin/env python3
import json
import os
import sys

import requests

from auth_manager import get_valid_token
from tado_config import HOME_ID, ZONE_ID, ZONE_NAME, require_config


API_BASE = "https://my.tado.com/api/v2"


def _round(value):
    if value is None:
        return None
    return round(float(value), 1)


def _get_json(path):
    token = get_valid_token()
    response = requests.get(
        f"{API_BASE}{path}",
        headers={"Authorization": f"Bearer {token}"},
        timeout=20,
    )
    if not response.ok:
        raise RuntimeError(f"Tado API request failed ({response.status_code}): {response.text}")
    return response.json()


def _resolve_home_id():
    if HOME_ID:
        return HOME_ID

    data = _get_json("/me")
    homes = data.get("homes") or []
    if not homes:
        raise RuntimeError("Tado account has no homes in /api/v2/me response")
    return str(homes[0]["id"])


def _resolve_zone_id(home_id):
    if ZONE_ID:
        return ZONE_ID

    zones = _get_json(f"/homes/{home_id}/zones")
    if not zones:
        raise RuntimeError(f"Tado home {home_id} has no zones")

    if ZONE_NAME:
        for zone in zones:
            if zone.get("name", "").strip().lower() == ZONE_NAME.strip().lower():
                return str(zone["id"])
        raise RuntimeError(f"Tado zone named '{ZONE_NAME}' was not found")

    return str(zones[0]["id"])


def get_ambient():
    home_id = _resolve_home_id()
    zone_id = _resolve_zone_id(home_id)
    data = _get_json(f"/homes/{home_id}/zones/{zone_id}/state")
    points = data.get("sensorDataPoints", {})
    inside = points.get("insideTemperature", {})
    humidity = points.get("humidity", {})
    return {
        "tempInt": _round(inside.get("celsius")),
        "humInt": _round(humidity.get("percentage")),
        "tempIntTimestamp": inside.get("timestamp"),
        "humIntTimestamp": humidity.get("timestamp"),
    }


def get_weather():
    home_id = _resolve_home_id()
    data = _get_json(f"/homes/{home_id}/weather")
    outside = data.get("outsideTemperature", {})
    solar = data.get("solarIntensity", {})
    weather = data.get("weatherState", {})
    return {
        "tempExt": _round(outside.get("celsius")),
        "intExt": _round(solar.get("percentage")),
        "solarIntensity": _round(solar.get("percentage")),
        "weather": weather.get("value"),
        "tempExtTimestamp": outside.get("timestamp"),
        "intExtTimestamp": solar.get("timestamp"),
        "weatherTimestamp": weather.get("timestamp"),
    }


def get_dashboard_data():
    return {**get_ambient(), **get_weather()}


def _print_response(payload):
    if os.environ.get("GATEWAY_INTERFACE"):
        print("Content-Type: application/json")
        print()
    print(json.dumps(payload))


if __name__ == "__main__":
    try:
        _print_response(get_dashboard_data())
    except Exception as exc:
        _print_response({"error": str(exc)})
        sys.exit(1)
