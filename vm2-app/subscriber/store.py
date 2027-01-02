import pymysql

INSERT_LAP = """
    INSERT IGNORE INTO laps (race_id, rider_id, lap, lap_time, sector1, sector2, sector3)
    SELECT id, %s, %s, %s, %s, %s, %s FROM races WHERE id = %s AND status = 'live'
"""

INSERT_OVERTAKE = """
    INSERT INTO race_events (race_id, lap, type, rider_id, other_rider_id)
    SELECT id, %s, 'overtake', %s, %s FROM races WHERE id = %s AND status = 'live'
"""


class RaceStore:
    def __init__(self, host, port, name, user, password):
        self.settings = {
            "host": host,
            "port": port,
            "database": name,
            "user": user,
            "password": password,
            "charset": "utf8mb4",
            "autocommit": True,
            "connect_timeout": 5,
        }
        self.connection = None

    def execute(self, sql, params):
        if self.connection is None:
            self.connection = pymysql.connect(**self.settings)
        with self.connection.cursor() as cursor:
            cursor.execute(sql, params)
            return cursor.fetchall()

    def reset(self):
        if self.connection is not None:
            try:
                self.connection.close()
            except pymysql.MySQLError:
                pass
        self.connection = None

    def save_lap(self, race_id, lap):
        sector1, sector2, sector3 = lap["sectors"]
        self.execute(
            INSERT_LAP,
            (lap["rider_id"], lap["lap"], lap["lap_time"], sector1, sector2, sector3, race_id),
        )

    def save_overtake(self, race_id, overtake):
        self.execute(
            INSERT_OVERTAKE,
            (overtake["lap"], overtake["overtaker_id"], overtake["overtaken_id"], race_id),
        )

    def is_live(self, race_id):
        rows = self.execute("SELECT status FROM races WHERE id = %s", (race_id,))
        return len(rows) == 1 and rows[0][0] == "live"
