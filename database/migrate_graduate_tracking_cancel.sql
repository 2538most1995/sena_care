-- Back up the database before running this once on an existing installation.
ALTER TABLE graduate_trackings
    ADD COLUMN cancelled_at TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN cancelled_by INT UNSIGNED DEFAULT NULL,
    ADD CONSTRAINT fk_tracking_cancelled_by
        FOREIGN KEY (cancelled_by) REFERENCES users (id) ON DELETE SET NULL;
