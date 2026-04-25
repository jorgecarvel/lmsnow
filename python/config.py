"""LMSNow Python Agent - Configuration"""
import os
from dotenv import load_dotenv

load_dotenv()

# Database
DB_HOST = os.getenv("DB_HOST", "localhost")
DB_PORT = int(os.getenv("DB_PORT", "3306"))
DB_NAME = os.getenv("DB_NAME", "lmsnow")
DB_USER = os.getenv("DB_USER", "root")
DB_PASS = os.getenv("DB_PASS", "")

# LMSNow API
API_BASE_URL = os.getenv("API_BASE_URL", "http://localhost:8080/lmsnow/api")
API_KEY      = os.getenv("INGEST_API_KEY", "change_me_in_production")

# Wazuh
WAZUH_API_URL  = os.getenv("WAZUH_API_URL",  "https://localhost:55000")
WAZUH_API_USER = os.getenv("WAZUH_API_USER", "wazuh-wui")
WAZUH_API_PASS = os.getenv("WAZUH_API_PASS", "")
WAZUH_INDEX    = os.getenv("WAZUH_INDEX",    "wazuh-alerts-4.x-*")

# Polling intervals (seconds)
MOODLE_POLL_INTERVAL  = int(os.getenv("MOODLE_POLL_INTERVAL", "300"))   # 5 min
WAZUH_POLL_INTERVAL   = int(os.getenv("WAZUH_POLL_INTERVAL",  "60"))    # 1 min

# Alert threshold: auto-create incident if rule_level >= this
AUTO_INCIDENT_LEVEL = int(os.getenv("AUTO_INCIDENT_LEVEL", "10"))

LOG_LEVEL = os.getenv("LOG_LEVEL", "INFO")
