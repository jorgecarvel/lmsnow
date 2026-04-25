"""
LMSNow - Python Agent Main Entry Point
Runs Moodle monitor and Wazuh sync as concurrent threads.
"""

import threading
import logging
import time
import signal
import sys
from config import MOODLE_POLL_INTERVAL, WAZUH_POLL_INTERVAL

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(threadName)s - %(message)s",
)
logger = logging.getLogger(__name__)

_stop_event = threading.Event()


def run_moodle():
    from moodle_monitor import poll_all_agents
    logger.info("Moodle Monitor thread started")
    while not _stop_event.is_set():
        try:
            poll_all_agents()
        except Exception as exc:
            logger.error("Moodle poll error: %s", exc)
        _stop_event.wait(MOODLE_POLL_INTERVAL)


def run_wazuh():
    from wazuh_sync import sync_cycle
    logger.info("Wazuh Sync thread started")
    while not _stop_event.is_set():
        try:
            sync_cycle()
        except Exception as exc:
            logger.error("Wazuh sync error: %s", exc)
        _stop_event.wait(WAZUH_POLL_INTERVAL)


def handle_shutdown(sig, frame):
    logger.info("Shutdown signal received, stopping...")
    _stop_event.set()
    sys.exit(0)


if __name__ == "__main__":
    signal.signal(signal.SIGINT,  handle_shutdown)
    signal.signal(signal.SIGTERM, handle_shutdown)

    logger.info("LMSNow Python Agent starting...")

    threads = [
        threading.Thread(target=run_moodle, name="MoodleMonitor", daemon=True),
        threading.Thread(target=run_wazuh,  name="WazuhSync",     daemon=True),
    ]

    for t in threads:
        t.start()

    logger.info("All services running. Press Ctrl+C to stop.")
    try:
        while not _stop_event.is_set():
            time.sleep(1)
    except KeyboardInterrupt:
        handle_shutdown(None, None)
