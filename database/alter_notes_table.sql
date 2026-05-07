USE ora_db;

-- Make the notes table match what the Notes UI + notes_api.php expects.
-- This script is idempotent: it only adds missing columns/constraints.

-- Add missing columns (nullable to avoid failing if existing rows exist).
SET @has_user_id := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE table_schema = 'ora_db' AND table_name = 'notes' AND column_name = 'user_id'
);
SET @has_task_id := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE table_schema = 'ora_db' AND table_name = 'notes' AND column_name = 'task_id'
);
SET @has_title := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE table_schema = 'ora_db' AND table_name = 'notes' AND column_name = 'title'
);

SET @sql := IF(@has_user_id = 0,
  'ALTER TABLE notes ADD COLUMN user_id INT UNSIGNED NULL AFTER note_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(@has_task_id = 0,
  'ALTER TABLE notes ADD COLUMN task_id INT UNSIGNED NULL AFTER user_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(@has_title = 0,
  'ALTER TABLE notes ADD COLUMN title VARCHAR(100) NULL AFTER task_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Add missing foreign keys.
SET @has_fk_user := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE table_schema = 'ora_db' AND table_name = 'notes' AND constraint_name = 'fk_notes_user'
    AND constraint_type = 'FOREIGN KEY'
);

SET @has_fk_task := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE table_schema = 'ora_db' AND table_name = 'notes' AND constraint_name = 'fk_notes_task'
    AND constraint_type = 'FOREIGN KEY'
);

SET @sql := IF(@has_fk_user = 0,
  'ALTER TABLE notes
     ADD CONSTRAINT fk_notes_user
     FOREIGN KEY (user_id) REFERENCES users(user_id)
     ON DELETE CASCADE
     ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(@has_fk_task = 0,
  'ALTER TABLE notes
     ADD CONSTRAINT fk_notes_task
     FOREIGN KEY (task_id) REFERENCES tasks(task_id)
     ON DELETE SET NULL
     ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

