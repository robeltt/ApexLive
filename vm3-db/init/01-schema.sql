CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(30)  NOT NULL,
    email         VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'steward', 'admin') NOT NULL DEFAULT 'user',
    is_active     BOOLEAN NOT NULL DEFAULT TRUE,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE remember_tokens (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    selector       CHAR(24) NOT NULL,
    validator_hash CHAR(64) NOT NULL,
    expires_at     DATETIME NOT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_remember_selector (selector),
    CONSTRAINT fk_remember_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username     VARCHAR(30) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    success      BOOLEAN NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_user_time (username, attempted_at),
    INDEX idx_login_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teams (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(60) NOT NULL,
    maker      VARCHAR(40) NOT NULL,
    color      CHAR(7)     NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_teams_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE riders (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number      TINYINT UNSIGNED NOT NULL,
    first_name  VARCHAR(40) NOT NULL,
    last_name   VARCHAR(40) NOT NULL,
    team_id     INT UNSIGNED NOT NULL,
    nationality CHAR(2)     NOT NULL,
    birth_date  DATE NULL,
    base_pace   DECIMAL(6,3) NOT NULL,
    photo_path  VARCHAR(255) NULL,
    is_active   BOOLEAN NOT NULL DEFAULT TRUE,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_riders_number (number),
    INDEX idx_riders_team (team_id),
    CONSTRAINT fk_riders_team FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE favourites (
    user_id    INT UNSIGNED NOT NULL,
    rider_id   INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, rider_id),
    CONSTRAINT fk_favourites_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
    CONSTRAINT fk_favourites_rider FOREIGN KEY (rider_id) REFERENCES riders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE races (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(80) NOT NULL,
    track        VARCHAR(60) NOT NULL,
    laps         TINYINT UNSIGNED NOT NULL,
    scheduled_at DATETIME NOT NULL,
    status       ENUM('scheduled', 'live', 'finished', 'cancelled') NOT NULL DEFAULT 'scheduled',
    started_at   DATETIME NULL,
    finished_at  DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_races_status_time (status, scheduled_at),
    CONSTRAINT chk_races_laps CHECK (laps BETWEEN 1 AND 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE race_entries (
    race_id    INT UNSIGNED NOT NULL,
    rider_id   INT UNSIGNED NOT NULL,
    grid_pos   TINYINT UNSIGNED NULL,
    final_pos  TINYINT UNSIGNED NULL,
    total_time DECIMAL(9,3) NULL,
    points     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (race_id, rider_id),
    UNIQUE KEY uq_entries_grid (race_id, grid_pos),
    INDEX idx_entries_rider (rider_id),
    CONSTRAINT fk_entries_race  FOREIGN KEY (race_id)  REFERENCES races (id)  ON DELETE CASCADE,
    CONSTRAINT fk_entries_rider FOREIGN KEY (rider_id) REFERENCES riders (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laps (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    race_id     INT UNSIGNED NOT NULL,
    rider_id    INT UNSIGNED NOT NULL,
    lap         TINYINT UNSIGNED NOT NULL,
    lap_time    DECIMAL(7,3) NOT NULL,
    sector1     DECIMAL(6,3) NULL,
    sector2     DECIMAL(6,3) NULL,
    sector3     DECIMAL(6,3) NULL,
    recorded_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    UNIQUE KEY uq_laps_race_rider_lap (race_id, rider_id, lap),
    CONSTRAINT fk_laps_entry FOREIGN KEY (race_id, rider_id) REFERENCES race_entries (race_id, rider_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE race_events (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    race_id        INT UNSIGNED NOT NULL,
    lap            TINYINT UNSIGNED NOT NULL,
    type           ENUM('overtake') NOT NULL,
    rider_id       INT UNSIGNED NOT NULL,
    other_rider_id INT UNSIGNED NULL,
    created_at     DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    INDEX idx_events_race (race_id, lap),
    CONSTRAINT fk_events_race        FOREIGN KEY (race_id)        REFERENCES races (id)  ON DELETE CASCADE,
    CONSTRAINT fk_events_rider       FOREIGN KEY (rider_id)       REFERENCES riders (id) ON DELETE RESTRICT,
    CONSTRAINT fk_events_other_rider FOREIGN KEY (other_rider_id) REFERENCES riders (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE personal_best_log (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    race_id   INT UNSIGNED NOT NULL,
    rider_id  INT UNSIGNED NOT NULL,
    lap       TINYINT UNSIGNED NOT NULL,
    lap_time  DECIMAL(7,3) NOT NULL,
    logged_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    INDEX idx_pb_race_rider (race_id, rider_id),
    CONSTRAINT fk_pb_entry FOREIGN KEY (race_id, rider_id) REFERENCES race_entries (race_id, rider_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE predictions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    race_id        INT UNSIGNED NOT NULL,
    p1_rider_id    INT UNSIGNED NOT NULL,
    p2_rider_id    INT UNSIGNED NOT NULL,
    p3_rider_id    INT UNSIGNED NOT NULL,
    points_awarded SMALLINT UNSIGNED NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_predictions_user_race (user_id, race_id),
    INDEX idx_predictions_race (race_id),
    CONSTRAINT fk_predictions_user FOREIGN KEY (user_id)     REFERENCES users (id)  ON DELETE CASCADE,
    CONSTRAINT fk_predictions_race FOREIGN KEY (race_id)     REFERENCES races (id)  ON DELETE CASCADE,
    CONSTRAINT fk_predictions_p1   FOREIGN KEY (p1_rider_id) REFERENCES riders (id) ON DELETE RESTRICT,
    CONSTRAINT fk_predictions_p2   FOREIGN KEY (p2_rider_id) REFERENCES riders (id) ON DELETE RESTRICT,
    CONSTRAINT fk_predictions_p3   FOREIGN KEY (p3_rider_id) REFERENCES riders (id) ON DELETE RESTRICT,
    CONSTRAINT chk_predictions_distinct CHECK (
        p1_rider_id <> p2_rider_id AND p1_rider_id <> p3_rider_id AND p2_rider_id <> p3_rider_id
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
