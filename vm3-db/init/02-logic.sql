DELIMITER $$

CREATE TRIGGER trg_laps_personal_best
AFTER INSERT ON laps
FOR EACH ROW
BEGIN
    DECLARE previous_best DECIMAL(7,3);

    SELECT MIN(lap_time) INTO previous_best
    FROM laps
    WHERE race_id = NEW.race_id
      AND rider_id = NEW.rider_id
      AND id <> NEW.id;

    IF previous_best IS NULL OR NEW.lap_time < previous_best THEN
        INSERT INTO personal_best_log (race_id, rider_id, lap, lap_time)
        VALUES (NEW.race_id, NEW.rider_id, NEW.lap, NEW.lap_time);
    END IF;
END$$

CREATE PROCEDURE rider_report(IN p_race_id INT UNSIGNED, IN p_rider_id INT UNSIGNED)
BEGIN
    SELECT l.lap,
           l.lap_time,
           l.sector1,
           l.sector2,
           l.sector3,
           l.lap_time - MIN(l.lap_time) OVER () AS gap_to_best,
           EXISTS (
               SELECT 1 FROM personal_best_log pb
               WHERE pb.race_id = l.race_id AND pb.rider_id = l.rider_id AND pb.lap = l.lap
           ) AS is_personal_best
    FROM laps l
    WHERE l.race_id = p_race_id
      AND l.rider_id = p_rider_id
    ORDER BY l.lap;
END$$

DELIMITER ;

CREATE VIEW v_race_leaderboard AS
SELECT e.race_id,
       r.id AS rider_id,
       r.number,
       CONCAT(r.first_name, ' ', r.last_name) AS rider_name,
       t.name AS team_name,
       t.color AS team_color,
       COUNT(l.id) AS laps_done,
       SUM(l.lap_time) AS total_time,
       MIN(l.lap_time) AS best_lap
FROM race_entries e
INNER JOIN riders r ON r.id = e.rider_id
INNER JOIN teams t ON t.id = r.team_id
LEFT JOIN laps l ON l.race_id = e.race_id AND l.rider_id = e.rider_id
GROUP BY e.race_id, r.id, r.number, r.first_name, r.last_name, t.name, t.color;

CREATE VIEW v_championship AS
SELECT r.id AS rider_id,
       r.number,
       CONCAT(r.first_name, ' ', r.last_name) AS rider_name,
       t.name AS team_name,
       t.color AS team_color,
       COUNT(e.race_id) AS races,
       COALESCE(SUM(e.points), 0) AS points,
       COALESCE(SUM(e.final_pos = 1), 0) AS wins,
       COALESCE(SUM(e.final_pos <= 3), 0) AS podiums
FROM riders r
INNER JOIN teams t ON t.id = r.team_id
LEFT JOIN (
    race_entries e
    INNER JOIN races ra ON ra.id = e.race_id AND ra.status = 'finished'
) ON e.rider_id = r.id
GROUP BY r.id, r.number, r.first_name, r.last_name, t.name, t.color;

CREATE VIEW v_predictor_leaderboard AS
SELECT u.id AS user_id,
       u.username,
       COUNT(p.id) AS predictions,
       COALESCE(SUM(p.points_awarded), 0) AS points
FROM users u
INNER JOIN predictions p ON p.user_id = u.id
WHERE p.points_awarded IS NOT NULL
GROUP BY u.id, u.username;
