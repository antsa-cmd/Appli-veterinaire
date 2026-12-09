CREATE TABLE IF NOT EXISTS email_verifications (
    user_id INTEGER PRIMARY KEY,
    verified_at TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
);

INSERT OR IGNORE INTO email_verifications (user_id, verified_at)
SELECT id, created_at FROM users;
