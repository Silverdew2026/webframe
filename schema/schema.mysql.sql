CREATE TABLE IF NOT EXISTS userinfo (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(32) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS usersession (
    sid         CHAR(32) NOT NULL,
    uid         INT UNSIGNED NOT NULL,
    last_active DATETIME NOT NULL,
    PRIMARY KEY (sid),
    KEY idx_uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notes (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    uid        INT UNSIGNED NOT NULL,
    body       VARCHAR(500) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
