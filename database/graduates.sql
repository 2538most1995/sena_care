-- ============================================================
-- Graduate tracking (ผู้สำเร็จการศึกษา)
-- Graduates are synced from the SDL_school "graduates" endpoint.
-- Cancelled follow-ups keep their history; an image is downscaled on upload.
-- ============================================================

CREATE TABLE IF NOT EXISTS graduates (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_code VARCHAR(30) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    level_id TINYINT UNSIGNED NOT NULL DEFAULT 0,
    level_label VARCHAR(100) DEFAULT NULL,
    group_code VARCHAR(30) DEFAULT NULL,
    group_name VARCHAR(255) DEFAULT NULL,
    graduation_term VARCHAR(20) NOT NULL,
    learning_center_id INT UNSIGNED DEFAULT NULL,
    synced_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_graduates_completion (student_code, graduation_term, level_id),
    KEY idx_graduates_term (graduation_term),
    KEY idx_graduates_group (group_code),
    KEY idx_graduates_center (learning_center_id),
    CONSTRAINT fk_graduates_center FOREIGN KEY (learning_center_id) REFERENCES learning_centers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS graduate_trackings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    graduate_id INT UNSIGNED NOT NULL,
    categories JSON NOT NULL,
    other_detail TEXT DEFAULT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    image_rotation SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    tracked_by INT UNSIGNED NOT NULL,
    tracked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at TIMESTAMP NULL DEFAULT NULL,
    cancelled_by INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_tracking_graduate (graduate_id),
    CONSTRAINT fk_tracking_graduate FOREIGN KEY (graduate_id) REFERENCES graduates (id) ON DELETE CASCADE,
    CONSTRAINT fk_tracking_user FOREIGN KEY (tracked_by) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tracking_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
