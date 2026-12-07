import os
import runpy


def _load_dotenv():
    here = os.path.abspath(os.path.dirname(__file__))
    candidates = [
        os.path.join(os.getcwd(), ".env"),
        os.path.join(here, ".env"),
        os.path.join(os.path.dirname(here), ".env"),
    ]

    for path in candidates:
        if not os.path.exists(path):
            continue

        with open(path, "r", encoding="utf-8") as handle:
            for line in handle:
                line = line.strip()
                if not line or line.startswith("#") or "=" not in line:
                    continue

                key, value = line.split("=", 1)
                key = key.strip()
                value = value.strip().strip('"').strip("'")
                if key and key not in os.environ:
                    os.environ[key] = value
        return path

    return None


DOTENV_FILE = _load_dotenv()
REPO_DATA_DIR = os.path.abspath(
    os.path.join(os.path.dirname(__file__), os.pardir, "data", "tado")
)
DEFAULT_CONFIG_DIR = REPO_DATA_DIR if os.path.isdir(REPO_DATA_DIR) else "/var/lib/homeserver/tado"

CONFIG_DIR = os.environ.get("TADO_CONFIG_DIR", DEFAULT_CONFIG_DIR).strip()
LEGACY_CONFIG_FILE = os.environ.get(
    "TADO_CONFIG_FILE",
    os.path.join(CONFIG_DIR, "tado_config.py"),
).strip()


def _load_legacy_config():
    if not LEGACY_CONFIG_FILE or not os.path.exists(LEGACY_CONFIG_FILE):
        return {}

    try:
        return runpy.run_path(LEGACY_CONFIG_FILE)
    except Exception as exc:
        raise RuntimeError(f"Unable to load Tado config file {LEGACY_CONFIG_FILE}: {exc}") from exc


def _read_env(name, default=""):
    return os.environ.get(name, default).strip()


_legacy_config = _load_legacy_config()
DEFAULT_CLIENT_ID = "1bb50063-6b0c-4d11-bd99-387f4a91cc46"


def _read_config(name, default=""):
    env_value = _read_env(f"TADO_{name}")
    if env_value:
        return env_value

    legacy_value = _legacy_config.get(name, default)
    if legacy_value is None:
        return default

    return str(legacy_value).strip()


CLIENT_ID = _read_config("CLIENT_ID", DEFAULT_CLIENT_ID)
HOME_ID = _read_config("HOME_ID")
ZONE_ID = _read_config("ZONE_ID")
ZONE_NAME = _read_config("ZONE_NAME")
TOKEN_FILE = _read_env(
    "TADO_TOKEN_FILE",
    str(_legacy_config.get("TOKEN_FILE") or os.path.join(CONFIG_DIR, "tokens.json")),
)


def require_config(*names):
    missing = [name for name in names if not globals().get(name)]
    if missing:
        raise RuntimeError(
            "Missing Tado configuration: "
            + ", ".join(missing)
            + f" (dotenv={DOTENV_FILE or 'not found'}, config_file={LEGACY_CONFIG_FILE})"
        )
