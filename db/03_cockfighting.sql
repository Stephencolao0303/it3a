-- 1. Wallet for every user (existing users get 1000 points)
ALTER TABLE users
ADD COLUMN user_balance DECIMAL(12,2) NOT NULL DEFAULT 1000.00;

-- 2. Fights table
CREATE TABLE IF NOT EXISTS fights (
    fight_id INT AUTO_INCREMENT PRIMARY KEY,
    fight_number INT NOT NULL,

    -- Meron = red side, Wala = other side
    meron_name VARCHAR(50) NOT NULL,
    wala_name VARCHAR(50) NOT NULL,

    -- open = accepting bets, closed = waiting for result
    fight_status ENUM('open','closed','finished','cancelled') NOT NULL DEFAULT 'open',

    -- Result
    fight_winner ENUM('meron','wala','draw') NULL DEFAULT NULL,
    fight_win_method VARCHAR(50) NULL DEFAULT NULL,

    fight_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fight_finished_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- 3. Bets table
CREATE TABLE IF NOT EXISTS bets (
    bet_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    fight_id INT NOT NULL,

    bet_side ENUM('meron','wala') NOT NULL,
    bet_amount DECIMAL(12,2) NOT NULL,
    bet_status ENUM('pending','won','lost','refunded') NOT NULL DEFAULT 'pending',
    bet_payout DECIMAL(12,2) NOT NULL DEFAULT 0.00,

    bet_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- One bet per user per fight
    UNIQUE KEY uq_user_fight (user_id, fight_id),

    CONSTRAINT fk_bets_user
    FOREIGN KEY (user_id) REFERENCES users(user_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

    CONSTRAINT fk_bets_fight
    FOREIGN KEY (fight_id) REFERENCES fights(fight_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- 4. Sample fights
INSERT INTO fights (fight_number, meron_name, wala_name) VALUES
(1, 'Red Rooster', 'Blue Thunder'),
(2, 'Black Hawk', 'Golden Spur'),
(3, 'Iron Wing', 'Silver Blade');

UPDATE user_sessions SET session_end_time = NOW() WHERE session_end_time IS NULL;

-- Second test user (same password as your other accounts)
INSERT INTO users (user_email, user_username, user_password, user_role)
VALUES (
    'user2@example.com',
    'user2',
    '$2y$10$HNfhClczEWBxcFuJwP53iu2Y75Tba7IEtmX8vX.1tp0dZ5EVt9CbO',
    'user'
);

-- Add points to a user
UPDATE users SET user_balance = user_balance + 500 WHERE user_username = 'user';

-- fights
INSERT INTO fights (fight_number, meron_name, wala_name) VALUES
(4, 'Fire Beak', 'Night Talon'),
(5, 'Storm Claw', 'Gold Crest');


DELETE FROM bets;
UPDATE users SET user_balance = 1000.00;
UPDATE fights
SET fight_status = 'open',
    fight_winner = NULL,
    fight_win_method = NULL,
    fight_finished_at = NULL;