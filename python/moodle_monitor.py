"""
LMSNow - Moodle Monitor Service
Polls each registered Moodle instance via REST API,
fetches recent log events, and pushes alerts to LMSNow.
"""

import logging
import time
import requests
from datetime import datetime, timedelta
from config import API_BASE_URL, API_KEY, MOODLE_POLL_INTERVAL
import db

logging.basicConfig(level=logging.INFO, format="%(asctime)s [%(levelname)s] %(message)s")
logger = logging.getLogger(__name__)

# Events that should generate security alerts
SUSPICIOUS_EVENTS = {
    r"\core\event\user_login_failed":     {"rule_id": "5710", "level": 8,  "tactic": "Credential Access", "technique": "T1110"},
    r"\core\event\user_password_updated": {"rule_id": "5712", "level": 6,  "tactic": "Persistence",       "technique": "T1098"},
    r"\core\event\user_created":          {"rule_id": "5713", "level": 5,  "tactic": "Persistence",       "technique": "T1136"},
    r"\core\event\course_deleted":        {"rule_id": "5720", "level": 9,  "tactic": "Impact",            "technique": None},
    r"\core\event\user_deleted":          {"rule_id": "5721", "level": 9,  "tactic": "Impact",            "technique": None},
    r"\core\event\role_assigned":         {"rule_id": "5714", "level": 7,  "tactic": "Privilege Escalation", "technique": "T1098"},
    r"\core\event\user_loggedin":         {"rule_id": "5715", "level": 3,  "tactic": "Initial Access",    "technique": "T1078"},
}


def get_moodle_logs(agent: dict, since_ts: int) -> list[dict]:
    """Pull logs from Moodle via core_table_get_dynamic_table_content or logstore."""
    url = agent["url"].rstrip("/") + "/webservice/rest/server.php"
    try:
        resp = requests.post(
            url,
            data={
                "wstoken": agent["token"],
                "wsfunction": "logstore_standard_log_get_log_entries",
                "moodlewsrestformat": "json",
                "logreader": "logstore_standard",
                "params[since]": since_ts,
            },
            timeout=15,
            verify=False,
        )
        data = resp.json()
        if isinstance(data, list):
            return data
        if isinstance(data, dict) and "events" in data:
            return data["events"]
        logger.warning("Unexpected Moodle response from %s: %s", agent["url"], str(data)[:200])
        return []
    except Exception as exc:
        logger.error("Error polling Moodle %s: %s", agent["url"], exc)
        return []


def process_event(event: dict, agent: dict) -> dict | None:
    """Convert Moodle event to LMSNow alert format if suspicious."""
    evtname = event.get("eventname", "")
    rule    = SUSPICIOUS_EVENTS.get(evtname)
    if not rule:
        return None

    ts = event.get("timecreated", int(time.time()))
    dt = datetime.fromtimestamp(ts).strftime("%Y-%m-%d %H:%M:%S")

    return {
        "agent_id":         agent["id"],
        "rule_id":          rule["rule_id"],
        "rule_level":       rule["level"],
        "rule_description": evtname,
        "mitre_tactic":     rule["tactic"],
        "mitre_technique":  rule["technique"],
        "user_name":        event.get("userfullname"),
        "source_ip":        event.get("ip"),
        "event_time":       dt,
        "raw_data":         event,
    }


def push_alerts(alerts: list[dict]) -> bool:
    """Send batch of alerts to LMSNow ingest API."""
    if not alerts:
        return True
    try:
        resp = requests.post(
            f"{API_BASE_URL}/alerts/ingest",
            json=alerts,
            headers={"X-Api-Key": API_KEY, "Content-Type": "application/json"},
            timeout=10,
        )
        data = resp.json()
        logger.info("Ingested %d alerts → API response: %s", len(alerts), data.get("message"))
        return resp.status_code == 200
    except Exception as exc:
        logger.error("Failed to push alerts: %s", exc)
        return False


def store_moodle_event(event: dict, agent: dict) -> None:
    """Persist raw event to moodle_events table."""
    import json
    ts = event.get("timecreated", int(time.time()))
    dt = datetime.fromtimestamp(ts).strftime("%Y-%m-%d %H:%M:%S")
    try:
        db.execute(
            """INSERT IGNORE INTO moodle_events
               (agent_id, event_name, event_component, user_id_moodle, user_fullname,
                context_id, object_id, object_table, ip_address, timecreated, raw_payload, processed)
               VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,1)""",
            (
                agent["id"],
                event.get("eventname"),
                event.get("component"),
                event.get("userid"),
                event.get("userfullname"),
                event.get("contextid"),
                event.get("objectid"),
                event.get("objecttable"),
                event.get("ip"),
                dt,
                json.dumps(event),
            ),
        )
    except Exception as exc:
        logger.error("DB insert error: %s", exc)


def poll_all_agents() -> None:
    """Main polling loop iteration."""
    agents = db.fetch_all("SELECT * FROM moodle_agents WHERE status != 'inactive'")
    if not agents:
        logger.info("No active Moodle agents registered.")
        return

    for agent in agents:
        logger.info("Polling Moodle agent: %s (%s)", agent["name"], agent["url"])
        since_ts = int((datetime.now() - timedelta(seconds=MOODLE_POLL_INTERVAL * 2)).timestamp())

        events = get_moodle_logs(agent, since_ts)
        logger.info("  → %d events from %s", len(events), agent["name"])

        alerts_to_push = []
        for event in events:
            store_moodle_event(event, agent)
            alert = process_event(event, agent)
            if alert:
                alerts_to_push.append(alert)

        if alerts_to_push:
            push_alerts(alerts_to_push)

        # Update last_seen
        db.execute(
            "UPDATE moodle_agents SET last_seen = NOW(), status = 'active' WHERE id = %s",
            (agent["id"],),
        )


def run():
    logger.info("LMSNow Moodle Monitor started (interval: %ds)", MOODLE_POLL_INTERVAL)
    while True:
        try:
            poll_all_agents()
        except Exception as exc:
            logger.error("Poll cycle error: %s", exc)
        time.sleep(MOODLE_POLL_INTERVAL)


if __name__ == "__main__":
    run()
