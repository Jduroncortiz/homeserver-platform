# Tado integration

The dashboard reads live Tado values through `get_dashboard_data.py`.

Authentication uses tado°'s OAuth2 device code flow with the public client id
documented by tado° for hobbyist/open-source API access. You can still override
the client id if tado° changes it or if you have your own:

- `TADO_CLIENT_ID`
- `TADO_HOME_ID`
- `TADO_ZONE_ID`
- `TADO_ZONE_NAME`
- `TADO_TOKEN_FILE`, defaulting to `/var/lib/homeserver/tado/tokens.json`

`TADO_HOME_ID` and `TADO_ZONE_ID` are optional when the account has a simple setup.
If they are omitted, the integration reads `/api/v2/me`, selects the first home,
and selects either `TADO_ZONE_NAME` or the first zone.

Or from a legacy config file copied to `data/tado/tado_config.py`:

```python
CLIENT_ID = "..."
HOME_ID = "..."
ZONE_ID = "..."
# Optional alternative:
ZONE_NAME = "Living"
```

Token setup:

```bash
docker compose run --rm web python3 /opt/homeserver/tado/auth_manager.py
```

You can also copy an existing `tokens.json` into `data/tado/tokens.json`.
When running the scripts directly from the repository, `.env` is read from the
repository root and tokens default to `data/tado/tokens.json`.

Diagnostics:

```bash
docker compose exec web python3 /opt/homeserver/tado/diagnose.py
curl http://localhost:8080/php/system/dashboard-data.php
curl http://localhost:8080/php/system/tado-live-check.php
```
