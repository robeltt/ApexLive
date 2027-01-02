import random

SECTOR_SHARES = (0.31, 0.37, 0.32)
START_REACTION = 1.5
GRID_SLOT_DELAY = 0.25
FORM_SPREAD = 0.25
LAP_SPREAD = 0.35
TYRE_WEAR_PER_LAP = 0.02

MAX_SPEED = 345
MIN_SPEED = 85
MAX_LEAN = 62
CORNERS = ((0.10, 0.9), (0.20, 0.6), (0.31, 0.8), (0.43, 0.5), (0.54, 0.9), (0.66, 0.7), (0.78, 0.6), (0.90, 1.0))
BRAKING_ZONE = 0.035
EXIT_ZONE = 0.045


def riding_state(progress):
    intensity = 0.0
    braking = False
    for apex, severity in CORNERS:
        if apex - BRAKING_ZONE <= progress <= apex:
            intensity = severity * (1 - (apex - progress) / BRAKING_ZONE)
            braking = True
        elif apex < progress <= apex + EXIT_ZONE:
            intensity = severity * (1 - (progress - apex) / EXIT_ZONE)

    speed = MAX_SPEED - (MAX_SPEED - MIN_SPEED) * intensity + random.uniform(-4, 4)
    return {
        "speed": round(speed),
        "throttle": 0 if braking else round(100 * (1 - 0.6 * intensity)),
        "brake": round(100 * (1 - intensity)) if braking else 0,
        "lean": round(MAX_LEAN * intensity),
        "gear": max(1, min(6, 1 + int((speed - 60) / 48))),
    }


class RaceRider:
    def __init__(self, data):
        self.id = int(data["id"])
        self.number = int(data["number"])
        self.name = str(data["name"])
        self.grid_pos = int(data["grid_pos"])
        self.pace = float(data["pace"]) + random.gauss(0, FORM_SPREAD)
        self.start_delay = START_REACTION + GRID_SLOT_DELAY * (self.grid_pos - 1)
        self.lap = 0
        self.lap_started_at = 0.0
        self.finished_at = None
        self.next_lap()

    def next_lap(self):
        self.lap += 1
        riding_time = self.pace + TYRE_WEAR_PER_LAP * self.lap + random.gauss(0, LAP_SPREAD)
        delay = self.start_delay if self.lap == 1 else 0.0
        shares = [share + random.gauss(0, 0.002) for share in SECTOR_SHARES]
        sectors = [round(riding_time * share / sum(shares), 3) for share in shares]
        sectors[0] = round(sectors[0] + delay, 3)
        self.delay = delay
        self.sectors = sectors
        self.lap_time = round(sum(sectors), 3)
        self.lap_ends_at = round(self.lap_started_at + self.lap_time, 3)

    def cross_line(self, total_laps):
        self.lap_started_at = self.lap_ends_at
        if self.lap == total_laps:
            self.finished_at = self.lap_ends_at
        else:
            self.next_lap()

    def progress(self, race_time):
        elapsed = race_time - self.lap_started_at - self.delay
        return max(0.0, min(0.9999, elapsed / (self.lap_time - self.delay)))

    def sector(self, race_time):
        elapsed = race_time - self.lap_started_at
        if elapsed < self.sectors[0]:
            return 1
        return 2 if elapsed < self.sectors[0] + self.sectors[1] else 3

    def running_order(self, race_time):
        if self.finished_at is not None:
            return (0, self.finished_at, self.grid_pos)
        return (1, -(self.lap + self.progress(race_time)), self.grid_pos)


class Race:
    def __init__(self, data):
        self.id = int(data["race_id"])
        self.name = str(data["name"])
        self.total_laps = int(data["laps"])
        self.time_scale = float(data["time_scale"])
        self.riders = sorted((RaceRider(rider) for rider in data["riders"]), key=lambda rider: rider.grid_pos)
        if not self.riders or self.total_laps < 1 or self.time_scale <= 0:
            raise ValueError("a race needs riders, laps and a positive time scale")
        self.time = 0.0
        self.crossings = {}
        self.leader_times = {}

    @property
    def finished(self):
        return all(rider.finished_at is not None for rider in self.riders)

    def advance(self, seconds):
        self.time += seconds * self.time_scale
        laps = self.complete_laps()
        return laps, self.overtakes()

    def complete_laps(self):
        laps = []
        while True:
            crossing = [rider for rider in self.riders if rider.finished_at is None and rider.lap_ends_at <= self.time]
            if not crossing:
                return laps
            rider = min(crossing, key=lambda item: (item.lap_ends_at, item.grid_pos))
            lap = rider.lap
            crossed_at = rider.lap_ends_at
            position = self.crossings.get(lap, 0) + 1
            self.crossings[lap] = position
            leader_time = self.leader_times.setdefault(lap, crossed_at)
            laps.append((rider, {
                "rider_id": rider.id,
                "number": rider.number,
                "lap": lap,
                "lap_time": rider.lap_time,
                "sectors": rider.sectors,
                "position": position,
                "gap": round(crossed_at - leader_time, 3),
                "total_time": crossed_at,
            }))
            rider.cross_line(self.total_laps)

    def overtakes(self):
        previous = self.riders
        self.riders = sorted(previous, key=lambda rider: rider.running_order(self.time))
        old_index = {rider.id: index for index, rider in enumerate(previous)}
        events = []
        for index, rider in enumerate(self.riders):
            for other in self.riders[index + 1:]:
                if old_index[other.id] < old_index[rider.id]:
                    events.append({"lap": rider.lap, "overtaker_id": rider.id, "overtaken_id": other.id})
        return events

    def telemetry(self):
        messages = []
        for position, rider in enumerate(self.riders, start=1):
            if rider.finished_at is not None:
                continue
            progress = rider.progress(self.time)
            messages.append((rider, {
                "rider_id": rider.id,
                "number": rider.number,
                "lap": rider.lap,
                "sector": rider.sector(self.time),
                "progress": round(progress, 4),
                "position": position,
                "t": round(self.time, 1),
                **riding_state(progress),
            }))
        return messages
