import json
import os
import queue
import signal
import sys
import time

import paho.mqtt.client as mqtt

from race import Race

TICK_SECONDS = 0.5
CLIENT_ID = "apexlive-simulator"
CONTROL_TOPIC = "control/race/+"


def required_env(name):
    value = os.environ.get(name, "")
    if value == "":
        sys.exit(f"Missing environment variable: {name}")
    return value


class Simulator:
    def __init__(self, host, port, username, password):
        self.host = host
        self.port = port
        self.commands = queue.Queue()
        self.races = {}
        self.running = True
        self.client = mqtt.Client(mqtt.CallbackAPIVersion.VERSION2, client_id=CLIENT_ID, clean_session=False)
        self.client.username_pw_set(username, password)
        self.client.on_connect = self.on_connect
        self.client.on_disconnect = self.on_disconnect
        self.client.on_message = self.on_message

    def on_connect(self, client, userdata, flags, reason_code, properties):
        if reason_code.is_failure:
            print(f"The broker refused the simulator: {reason_code}")
            return
        client.subscribe(CONTROL_TOPIC, qos=1)
        print("Connected to the broker. Waiting for a race to start.")

    def on_disconnect(self, client, userdata, flags, reason_code, properties):
        print(f"Disconnected from the broker: {reason_code}")

    def on_message(self, client, userdata, message):
        try:
            self.commands.put((message.topic, json.loads(message.payload)))
        except ValueError:
            print(f"Ignored a message that is not JSON on {message.topic}")

    def publish(self, topic, payload, qos=0, retain=False):
        self.client.publish(topic, json.dumps(payload), qos=qos, retain=retain)

    def handle_commands(self):
        while not self.commands.empty():
            topic, data = self.commands.get()
            try:
                if topic == "control/race/start":
                    self.start_race(data)
                elif topic == "control/race/stop":
                    self.stop_race(int(data["race_id"]))
            except (KeyError, TypeError, ValueError) as error:
                print(f"Ignored a bad command on {topic}: {error!r}")

    def start_race(self, data):
        race = Race(data)
        self.races[race.id] = race
        self.publish(f"race/{race.id}/status", {"status": "live", "laps": race.total_laps}, qos=1, retain=True)
        print(f"Race {race.id} started: {race.name}, {race.total_laps} laps, {len(race.riders)} riders")

    def stop_race(self, race_id):
        self.races.pop(race_id, None)
        self.publish(f"race/{race_id}/status", {"status": "stopped"}, qos=1, retain=True)
        print(f"Race {race_id} stopped")

    def advance(self, race, seconds):
        laps, overtakes = race.advance(seconds)

        for rider, lap in laps:
            self.publish(f"race/{race.id}/lap/{rider.number}", lap, qos=1)
            if lap["position"] == 1:
                print(f"Race {race.id} lap {lap['lap']}/{race.total_laps}: {rider.name} leads, {lap['lap_time']:.3f} s")
        for overtake in overtakes:
            self.publish(f"race/{race.id}/event/overtake", overtake, qos=1)
        for rider, telemetry in race.telemetry():
            self.publish(f"race/{race.id}/telemetry/{rider.number}", telemetry)

        if race.finished:
            del self.races[race.id]
            self.publish(f"race/{race.id}/status", {"status": "finished"}, qos=1, retain=True)
            podium = ", ".join(rider.name for rider in race.riders[:3])
            print(f"Race {race.id} finished. Podium: {podium}")

    def connect(self):
        while self.running:
            try:
                self.client.connect(self.host, self.port, keepalive=30)
                self.client.loop_start()
                return
            except OSError as error:
                print(f"The broker is not reachable yet: {error}")
                time.sleep(3)

    def stop(self, *_):
        self.running = False

    def run(self):
        self.connect()
        previous = time.monotonic()
        while self.running:
            time.sleep(TICK_SECONDS)
            now = time.monotonic()
            self.handle_commands()
            for race in list(self.races.values()):
                self.advance(race, now - previous)
            previous = now
        self.client.disconnect()
        self.client.loop_stop()


if __name__ == "__main__":
    simulator = Simulator(
        required_env("MQTT_HOST"),
        int(required_env("MQTT_PORT")),
        required_env("MQTT_SIMULATOR_USER"),
        required_env("MQTT_SIMULATOR_PASSWORD"),
    )
    signal.signal(signal.SIGTERM, simulator.stop)
    signal.signal(signal.SIGINT, simulator.stop)
    simulator.run()
