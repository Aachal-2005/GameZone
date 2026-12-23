
-- =====================================
-- GAMEZONE DATABASE
-- =====================================

CREATE DATABASE IF NOT EXISTS gamezone;

USE gamezone;


-- =====================================
-- 1. USERS TABLE
-- =====================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    total_points INT DEFAULT 0,
    games_played INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- =====================================
-- 2. GAMES TABLE
-- =====================================

CREATE TABLE IF NOT EXISTS games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    game_name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    min_players INT DEFAULT 2,
    max_players INT DEFAULT 2,
    status ENUM('active','inactive') DEFAULT 'active',
    game_category VARCHAR(100) DEFAULT 'Arcade',
    game_mode ENUM('single','multiplayer','both') DEFAULT 'both',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- =====================================
-- 3. ROOMS TABLE
-- =====================================

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_code VARCHAR(20) NOT NULL UNIQUE,
    game_id INT NOT NULL,
    host_id INT NOT NULL,
    max_players INT DEFAULT 2,
    status ENUM('waiting','playing','finished') DEFAULT 'waiting',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (game_id)
    REFERENCES games(id),

    FOREIGN KEY (host_id)
    REFERENCES users(id)
);


-- =====================================
-- 4. ROOM PLAYERS TABLE
-- =====================================

CREATE TABLE IF NOT EXISTS room_players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    score INT DEFAULT 0,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY unique_room_player (room_id, user_id),

    FOREIGN KEY (room_id)
    REFERENCES rooms(id)
    ON DELETE CASCADE,

    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE CASCADE
);


-- =====================================
-- 5. GAME HISTORY TABLE
-- =====================================

CREATE TABLE IF NOT EXISTS game_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    score INT DEFAULT 0,

    result ENUM('win','lose','draw')
    DEFAULT 'draw',

    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (room_id)
    REFERENCES rooms(id),

    FOREIGN KEY (user_id)
    REFERENCES users(id)
);


-- =====================================
-- 6. INSERT DEFAULT GAMES
-- =====================================

INSERT INTO games
(game_name, description, game_category, game_mode, min_players, max_players)

SELECT
    new_games.game_name,
    new_games.description,
    new_games.game_category,
    new_games.game_mode,
    new_games.min_players,
    new_games.max_players

FROM (

    SELECT
        'Subway Runner' AS game_name,
        'Run, jump and avoid obstacles while collecting coins.' AS description,
        'Arcade' AS game_category,
        'single' AS game_mode,
        1 AS min_players,
        1 AS max_players

    UNION ALL

    SELECT
        'Temple Adventure',
        'Explore the jungle and escape dangerous obstacles.',
        'Adventure',
        'single',
        1,
        1

    UNION ALL

    SELECT
        'Candy Crush Puzzle',
        'Match colourful candies and complete puzzle levels.',
        'Puzzle',
        'single',
        1,
        1

    UNION ALL

    SELECT
        'Arrow Escape',
        'Solve challenging arrow direction puzzles.',
        'Puzzle',
        'single',
        1,
        1

    UNION ALL

    SELECT
        'Car Racing',
        'Drive your car and beat the highest score.',
        'Racing',
        'both',
        1,
        2

    UNION ALL

    SELECT
        'Carrom Board',
        'Play carrom with friends online.',
        'Board',
        'multiplayer',
        2,
        2

    UNION ALL

    SELECT
        'Chess Master',
        'Challenge another player in online chess.',
        'Board',
        'multiplayer',
        2,
        2

    UNION ALL

    SELECT
        'Ludo Battle',
        'Play Ludo with friends.',
        'Board',
        'multiplayer',
        2,
        4

    UNION ALL

    SELECT
        'Bubble Shooter',
        'Shoot and match colourful bubbles.',
        'Puzzle',
        'single',
        1,
        1

    UNION ALL

    SELECT
        '2048 Puzzle',
        'Combine number tiles to reach 2048.',
        'Puzzle',
        'single',
        1,
        1

) AS new_games

WHERE NOT EXISTS (
    SELECT 1
    FROM games AS existing
    WHERE existing.game_name = new_games.game_name
);



