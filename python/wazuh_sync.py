"""
LMSNow - Wazuh Sync Service
Fetches recent security alerts from Wazuh API and pushes them to LMSNow.
Auto-creates incidents for high-severity alerts.
"""

import logging
import time
import json
import requests
from datetime import datetime, timedelta
from urllib3.exceptions import InsecureRequestWarning
from config import (
    WAZUH_API_URL, WAZUH_API_USER, WAZUH_API_PASS,
    API_BASE_URL, API_KEY, WAZUH_POLL_INTERVAL, AUTO_INCIDENT_LEVEL,
)
import db

requests.packages.urllib3.disable_warnings(InsecureRequestWarning)
logging.basicConfig(level=logging.INFO, format="%(asctime)s [%(levelname)s] %(message)s")
logger = logging.getLogger(__name__)

_wazuh_token: str | None = None
_token_expiry: float = 0


def get_wazuh_token() -> str | None:
    global _wazuh_token, _token_expiry
    if _wazuh_token and time.time() < _token_expiry:
        return _wazuh_token

    try:
        resp = requests.get(
            f"{WAZUH_API_URL}/security/user/authenticate",
            auth=(WAZUH_API_USER, WAZUH_API_PASS),
            verify=False,
            timeout=10,
        )
        data = resp.json()
        _wazuh_token = data.get("data", {}).get("token")
        _token_expiry = time.time() + 840  # refresh before 15-min expiry
        return _wazuh_token
    except Exception as exc:
        logger.error("Wazuh auth error: %s", exc)
        return None


def fetch_wazuh_alerts(limit: int = 500) -> list[dict]:
    token = get_wazuh_token()
    if not token:
        return []

    since = (datetime.utcnow() - timedelta(seconds=WAZUH_POLL_INTERVAL * 2)).strftime(
        "%Y-%m-%dT%H:%M:%S"
    )
    try:
        resp = requests.get(
            f"{WAZUH_API_URL}/alerts",
            headers={"Authorization": f"Bearer {token}"},
            params={
                "limit":       limit,
                "sort":        "-timestamp",
                "q":           f"timestamp>{since}",
            },
            verify=False,
            timeout=20,
        )
        data = resp.json()
        return data.get("data", {}).get("affected_items", [])
    except Exception as exc:
        logger.error("Wazuh alerts fetch error: %s", exc)
        return []


def wazuh_to_lmsnow(alert: dict, agent_id: int | None) -> dict:
    """Map Wazuh alert format to LMSNow alert format."""
    rule = alert.get("rule", {})
    agent = alert.get("agent", {})
    data  = alert.get("data", {})

    ts_raw = alert.get("timestamp", "")
    try:
        dt = datetime.strptime(ts_raw[:19], "%Y-%m-%dT%H:%M:%S").strftime("%Y-%m-%d %H:%M:%S")
    except Exception:
        dt = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

    mitre = rule.get("mitre", {})

    return {
        "agent_id":         agent_id,
        "rule_id":          str(rule.get("id", "")),
        "rule_level":       int(rule.get("level", 3)),
        "rule_description": rule.get("description", ""),
        "mitre_tactic":     (mitre.get("tactic") or [None])[0],
        "mitre_technique":  (mitre.get("id") or [None])[0],
        "user_name":        data.get("srcuser") or agent.get("name"),
        "source_ip":        data.get("srcip"),
        "event_time":       dt,
        "raw_data":         alert,
    }


def resolve_agent(wazuh_agent_name: str) -> int | None:
    """Find LMSNow moodle_agent matching the Wazuh agent name."""
    row = db.fetch_one(
        "SELECT id FROM moodle_agents WHERE name LIKE %s LIMIT 1",
        (f"%{wazuh_agent_name}%",),
    )
    return row["id"] if row else None


def push_alerts(alerts: list[dict]) -> None:
    if not alerts:
        return
    try:
        resp = requests.post(
            f"{API_BASE_URL}/alerts/ingest",
            json=alerts,
            headers={"X-Api-Key": API_KEY, "Content-Type": "application/json"},
            timeout=15,
        )
        logger.info("Pushed %d Wazuh alerts → %s", len(alerts), resp.json().get("message"))
    except Exception as exc:
        logger.error("Push alerts error: %s", exc)


def auto_create_incident(alert_data: dict, inserted_id: int) -> None:
    """Create incident automatically for critical alerts."""
    severity_map = {12: "critical", 9: "high", 6: "medium", 3: "low"}
    level = alert_data["rule_level"]
    severity = next((v for k, v in sorted(severity_map.items(), reverse=True) if level >= k), "info")

    try:
        db.execute(
            """INSERT INTO incidents
               (title, severity, status, agent_id, created_by, source, rule_id, mitre_tactic, mitre_technique)
               VALUES (%s,%s,'open',%s,1,'wazuh',%s,%s,%s)""",
            (
                f"[AUTO] {alert_data['rule_description'][:200]}",
                severity,
                alert_data["agent_id"],
                alert_data["rule_id"],
                alert_data["mitre_tactic"],
                alert_data["mitre_technique"],
            ),
        )
        logger.info("Auto-created incident for level-%d alert", level)
    except Exception as exc:
        logger.error("Auto-incident error: %s", exc)


def sync_cycle() -> None:
    raw_alerts = fetch_wazuh_alerts()
    if not raw_alerts:
        logger.info("No new Wazuh alerts.")
        return

    logger.info("Processing %d Wazuh alerts", len(raw_alerts))
    mapped = []
    for raw in raw_alerts:
        agent_name = raw.get("agent", {}).get("name", "")
        agent_id   = resolve_agent(agent_name)
        alert_data = wazuh_to_lmsnow(raw, agent_id)
        mapped.append(alert_data)

        if alert_data["rule_level"] >= AUTO_INCIDENT_LEVEL:
            auto_create_incident(alert_data, 0)

    push_alerts(mapped)


def run():
    logger.info("LMSNow Wazuh Sync started (interval: %ds)", WAZUH_POLL_INTERVAL)
    while True:
        try:
            sync_cycle()
        except Exception as exc:
            logger.error("Sync cycle error: %s", exc)
        time.sleep(WAZUH_POLL_INTERVAL)


if __name__ == "__main__":
    run()
