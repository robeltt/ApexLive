import json
import os
import signal
import sys
import time
import urllib.error
import urllib.request

import paho.mqtt.client as mqtt
import pymysql

from store import RaceStore

CLIENT_ID = "apexlive-subscriber"
TOPICS = [("race/+/lap/+", 1), ("race/+/event/overtake", 1), ("race/+/status", 1)]
RETRY_SECONDS = 3


def required_env(name):
    value = os.environ.get(name, "")
    if value == "":
        sys.exit(f"Missing environment variable: {name}")
    return value


class Subscriber:
    def __init__(self, store, api_url, secret):
        self.store = store
        self.api_url = api_url
        self.secret = secret
        self.client = mqtt.Client(
            mqtt.CallbackAPIVersion.VERSION2,
            client_id=CLIENT_ID,
            clean_session=False,
            manual_ack=True,
        )
        self.client.on_connect = self.on_connect
        self.client.on_disconnect = self.on_disconnect
        self.client.on_message = self.on_message

    def on_connect(self, client, userdata, flags, reason_code, properties):
        if reason_code.is_failure:
            print(f"The broker refused the subscriber: {reason_code}")
            return
        client.subscribe(TOPICS)
        print("Connected to the broker. Waiting for laps.")

    def on_disconnect(self, client, userdata, flags, reason_code, properties):
        print(f"Disconnected from the broker: {reason_code}")

    def on_message(self, client, userdata, message):
        while True:
            try:
                self.handle(message)
                break
            except (pymysql.OperationalError, pymysql.InterfaceError) as error:
                print(f"The database is not reachable, trying again: {error}")
                self.store.reset()
            except (pymysql.MySQLError, KeyError, TypeError, ValueError) as error:
                print(f"Ignored a bad message on {message.topic}: {error!r}")
                break
            except OSError as error:
                print(f"The API is not reachable, trying again: {error}")
            time.sleep(RETRY_SECONDS)
        client.ack(message.mid, message.qos)

    def handle(self, message):
        parts = message.topic.split("/")
        race_id = int(parts[1])
        data = json.loads(message.payload)

        if parts[2] == "lap":
            self.store.save_lap(race_id, data)
        elif parts[2] == "event":
            self.store.save_overtake(race_id, data)
        elif parts[2] == "status" and data["status"] == "finished" and self.store.is_live(race_id):
            self.finalize(race_id)

    def finalize(self, race_id):
        request = urllib.request.Request(
            f"{self.api_url}/api/internal/races/{race_id}/finalize",
            data=b"{}",
            headers={"Content-Type": "application/json", "X-Internal-Secret": self.secret},
            method="POST",
        )
        try:
            with urllib.request.urlopen(request, timeout=10):
                print(f"Race {race_id} is finished and its results are saved")
        except urllib.error.HTTPError as error:
            if error.code >= 500:
                raise
            print(f"The API did not finish race {race_id}: {error.code} {error.read().decode()}")

    def run(self, host, port, username, password):
        self.client.username_pw_set(username, password)
        while True:
            try:
                self.client.connect(host, port, keepalive=30)
                break
            except OSError as error:
                print(f"The broker is not reachable yet: {error}")
                time.sleep(RETRY_SECONDS)
        self.client.loop_forever()


if __name__ == "__main__":
    signal.signal(signal.SIGTERM, lambda *_: sys.exit(0))
    subscriber = Subscriber(
        RaceStore(
            required_env("DB_HOST"),
            int(required_env("DB_PORT")),
            required_env("DB_NAME"),
            required_env("DB_WRITE_USER"),
            required_env("DB_WRITE_PASSWORD"),
        ),
        required_env("API_INTERNAL_URL"),
        required_env("INTERNAL_SECRET"),
    )
    subscriber.run(
        required_env("MQTT_HOST"),
        int(required_env("MQTT_PORT")),
        required_env("MQTT_SUBSCRIBER_USER"),
        required_env("MQTT_SUBSCRIBER_PASSWORD"),
    )
