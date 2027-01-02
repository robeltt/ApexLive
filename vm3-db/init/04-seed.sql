SET NAMES utf8mb4;

START TRANSACTION;

UPDATE teams SET name = CONCAT('Old team ', id);
UPDATE riders SET number = number + 100 WHERE number < 100;
UPDATE riders SET is_active = FALSE WHERE id > 22;

INSERT INTO teams (id, name, maker, color) VALUES
    (1,  'Ducati Lenovo Team',          'Ducati',  '#CC0000'),
    (2,  'Aprilia Racing',              'Aprilia', '#52525B'),
    (3,  'Yamaha Factory Racing',       'Yamaha',  '#1D4ED8'),
    (4,  'Honda HRC Castrol',           'Honda',   '#9D174D'),
    (5,  'Red Bull KTM Factory Racing', 'KTM',     '#C2410C'),
    (6,  'VR46 Racing Team',            'Ducati',  '#8A6A00'),
    (7,  'Gresini Racing',              'Ducati',  '#0369A1'),
    (8,  'Pramac Racing',               'Yamaha',  '#7C3AED'),
    (9,  'LCR Honda',                   'Honda',   '#15803D'),
    (10, 'Trackhouse Racing',           'Aprilia', '#0F766E'),
    (11, 'Tech3 Racing',                'KTM',     '#78350F')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    maker = VALUES(maker),
    color = VALUES(color);

INSERT INTO riders (id, number, first_name, last_name, team_id, nationality, birth_date, base_pace, photo_path) VALUES
    (1,  37, 'Pedro',     'Acosta',          1,  'ES', '2004-05-25', 101.250, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/aa/Pedro_Acosta_at_the_2025_Italian_motorcycle_Grand_Prix.jpg/960px-Pedro_Acosta_at_the_2025_Italian_motorcycle_Grand_Prix.jpg'),
    (2,  25, 'Raúl',      'Fernández',       1,  'ES', '2000-10-23', 101.420, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c5/Raul_Fernandez_2021.jpg/960px-Raul_Fernandez_2021.jpg'),
    (3,  72, 'Marco',     'Bezzecchi',       2,  'IT', '1998-11-12', 101.260, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/e6/Marco_Bezzecchi_at_the_2025_Malaysian_motorcycle_Grand_Prix.jpg/960px-Marco_Bezzecchi_at_the_2025_Malaysian_motorcycle_Grand_Prix.jpg'),
    (4,  63, 'Francesco', 'Bagnaia',         2,  'IT', '1997-01-14', 101.300, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7d/Francesco_%27Pecco%27_Bagnaia_at_the_2023_Japanese_motorcycle_Grand_Prix_%28cropped%29.jpg/960px-Francesco_%27Pecco%27_Bagnaia_at_the_2023_Japanese_motorcycle_Grand_Prix_%28cropped%29.jpg'),
    (5,  89, 'Jorge',     'Martín',          3,  'ES', '1998-01-29', 101.310, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Jorge_Martin_at_the_2023_Japanese_motorcycle_Grand_Prix_%283x4_cropped%29.jpg/960px-Jorge_Martin_at_the_2023_Japanese_motorcycle_Grand_Prix_%283x4_cropped%29.jpg'),
    (6,  79, 'Ai',        'Ogura',           3,  'JP', '2001-01-26', 101.450, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/05/Ai_Ogura_at_the_2026_Spanish_Grand_Prix_%28cropped%29.jpg/960px-Ai_Ogura_at_the_2026_Spanish_Grand_Prix_%28cropped%29.jpg'),
    (7,  20, 'Fabio',     'Quartararo',      4,  'FR', '1999-04-20', 101.330, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c4/Fabio_Quartararo_at_the_2023_Japanese_motorcycle_Grand_Prix.jpg/960px-Fabio_Quartararo_at_the_2023_Japanese_motorcycle_Grand_Prix.jpg'),
    (8,  11, 'Diogo',     'Moreira',         4,  'BR', '2004-04-23', 101.560, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c6/Diogo_Moreira_at_the_2025_Italian_motorcycle_Grand_Prix_%28cropped%29.jpg/960px-Diogo_Moreira_at_the_2025_Italian_motorcycle_Grand_Prix_%28cropped%29.jpg'),
    (9,  73, 'Álex',      'Márquez',         5,  'ES', '1996-04-23', 101.290, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3f/%C3%81lex_M%C3%A1rquez_at_the_grid_before_the_start_of_2025_Dutch_TT_%28cropped%29.jpg/500px-%C3%81lex_M%C3%A1rquez_at_the_grid_before_the_start_of_2025_Dutch_TT_%28cropped%29.jpg'),
    (10, 49, 'Fabio',     'Di Giannantonio', 5,  'IT', '1998-10-10', 101.380, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/db/Fabio_Di_Giannantonio_at_the_2025_Malaysian_motorcycle_Grand_Prix_%28cropped%29.jpg/960px-Fabio_Di_Giannantonio_at_the_2025_Malaysian_motorcycle_Grand_Prix_%28cropped%29.jpg'),
    (11, 54, 'Fermín',    'Aldeguer',        6,  'ES', '2005-04-05', 101.400, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2c/Fermin_Aldeguer_at_the_2026_Spanish_Grand_Prix.jpg/960px-Fermin_Aldeguer_at_the_2026_Spanish_Grand_Prix.jpg'),
    (12, 16, 'Nicolò',    'Bulega',          6,  'IT', '1999-10-16', 101.500, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4d/Nicolo_Bulega_2024.jpg/960px-Nicolo_Bulega_2024.jpg'),
    (13, 36, 'Joan',      'Mir',             7,  'ES', '1997-09-01', 101.460, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8f/Joan_Mir_2023_%28cropped%29.jpg/960px-Joan_Mir_2023_%28cropped%29.jpg'),
    (14, 96, 'Daniel',    'Holgado',         7,  'ES', '2005-04-27', 101.620, 'https://upload.wikimedia.org/wikipedia/commons/4/4b/Daniel_Holgado_2019.jpg'),
    (15, 7,  'Toprak',    'Razgatlioglu',    8,  'TR', '1996-10-16', 101.480, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/bd/Toprak_Razgatlioglu_%28Cropped%29.jpg/960px-Toprak_Razgatlioglu_%28Cropped%29.jpg'),
    (16, 28, 'Izan',      'Guevara',         8,  'ES', '2004-06-28', 101.680, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3d/Podio_ETC_2._FIM_CEV_Repsol_2019_Arag%C3%B3n_%28cropped%29.jpg/500px-Podio_ETC_2._FIM_CEV_Repsol_2019_Arag%C3%B3n_%28cropped%29.jpg'),
    (17, 5,  'Johann',    'Zarco',           9,  'FR', '1990-07-16', 101.440, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/cb/Johann_Zarco_at_the_2022_San_Marino_Grand_Prix_at_Misano.jpg/960px-Johann_Zarco_at_the_2022_San_Marino_Grand_Prix_at_Misano.jpg'),
    (18, 80, 'David',     'Alonso',          9,  'CO', '2006-04-25', 101.640, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/14/David_Alonso_2025_%28cropped%29.jpg/960px-David_Alonso_2025_%28cropped%29.jpg'),
    (19, 33, 'Enea',      'Bastianini',      10, 'IT', '1997-12-30', 101.430, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a5/Enea_Bastianini_at_the_2026_Spanish_Grand_Prix.jpg/960px-Enea_Bastianini_at_the_2026_Spanish_Grand_Prix.jpg'),
    (20, 18, 'Manuel',    'González',        10, 'ES', '2002-08-04', 101.660, NULL),
    (21, 10, 'Luca',      'Marini',          11, 'IT', '1997-08-10', 101.470, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/aa/Luca_Marini_at_the_2025_Malaysian_Grand_Prix.jpg/960px-Luca_Marini_at_the_2025_Malaysian_Grand_Prix.jpg'),
    (22, 81, 'Senna',     'Agius',           11, 'AU', '2005-06-09', 101.700, NULL)
ON DUPLICATE KEY UPDATE
    photo_path = IF(last_name = VALUES(last_name), COALESCE(photo_path, VALUES(photo_path)), VALUES(photo_path)),
    number = VALUES(number),
    first_name = VALUES(first_name),
    last_name = VALUES(last_name),
    team_id = VALUES(team_id),
    nationality = VALUES(nationality),
    birth_date = VALUES(birth_date),
    base_pace = VALUES(base_pace),
    is_active = TRUE;

COMMIT;
