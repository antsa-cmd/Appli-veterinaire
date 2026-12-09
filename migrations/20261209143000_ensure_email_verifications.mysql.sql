CREATE TABLE IF NOT EXISTS email_verifications (
    user_id INT UNSIGNED NOT NULL,
    verified_at DATETIME NULL,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_email_verifications_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO email_verifications (user_id, verified_at)
SELECT id, created_at FROM users;
