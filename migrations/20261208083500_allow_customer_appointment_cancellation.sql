CREATE TABLE IF NOT EXISTS appointment_cancellations (
    appointment_id INTEGER PRIMARY KEY,
    user_id INTEGER,
    cancelled_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_appointment_cancellations_user
    ON appointment_cancellations(user_id);
