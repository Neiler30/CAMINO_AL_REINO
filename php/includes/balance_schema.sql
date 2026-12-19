-- Aplicar antes de habilitar el código. Sin ALTER ni cambios de saldos.
CREATE TABLE IF NOT EXISTS balance_settings (
 id TINYINT PRIMARY KEY, revision INT NOT NULL DEFAULT 1, rules TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO balance_settings(id,rules) VALUES(1,'{}');

CREATE TABLE IF NOT EXISTS campaign_hearts (
 user_id INT PRIMARY KEY, hearts SMALLINT NOT NULL, capacity SMALLINT NOT NULL,
 next_at BIGINT NULL, revision BIGINT NOT NULL DEFAULT 1,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO campaign_hearts(user_id,hearts,capacity)
 SELECT id,3,3 FROM users;

CREATE TABLE IF NOT EXISTS balance_events (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, kind VARCHAR(32) NOT NULL,
 amount INT NOT NULL, cost INT NOT NULL, actor INT NULL, detail TEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY(user_id,id), KEY(kind,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_balance (
 match_id CHAR(16) PRIMARY KEY, session_id INT NOT NULL, mode VARCHAR(32) NOT NULL,
 ranked TINYINT NOT NULL, roster VARCHAR(200) NOT NULL, rules TEXT NOT NULL,
 state VARCHAR(16) NOT NULL DEFAULT 'playing', flag VARCHAR(255) NOT NULL DEFAULT '',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY(roster,created_at), KEY(session_id,state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_receipts (
 match_id CHAR(16) NOT NULL, round_num SMALLINT NOT NULL, user_id INT NOT NULL,
 hit TINYINT NOT NULL, elapsed_ms INT NOT NULL,
 wisdom INT NOT NULL DEFAULT 0, PRIMARY KEY(match_id,round_num,user_id),
 KEY(user_id,match_id), FOREIGN KEY(match_id) REFERENCES room_balance(match_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_prizes (
 match_id CHAR(16) NOT NULL, user_id INT NOT NULL, amount INT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(match_id,user_id), KEY(user_id,amount),
 FOREIGN KEY(match_id) REFERENCES room_balance(match_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_allowance (
 day_key DATE NOT NULL, user_id INT NOT NULL, points INT NOT NULL DEFAULT 0,
 capped TINYINT NOT NULL DEFAULT 0, PRIMARY KEY(day_key,user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
