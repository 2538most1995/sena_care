-- Back up the existing database before running this migration once.
-- Preserve graduates.id and all graduate_trackings references.
UPDATE graduates SET level_id = 0 WHERE level_id IS NULL;
ALTER TABLE graduates
    MODIFY COLUMN level_id TINYINT UNSIGNED NOT NULL DEFAULT 0,
    DROP INDEX uq_graduates_code,
    ADD UNIQUE KEY uq_graduates_completion (student_code, graduation_term, level_id);

ALTER TABLE graduate_trackings
    ADD COLUMN image_rotation SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER image_path;
