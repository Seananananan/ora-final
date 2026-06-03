USE ora_db;

-- Add avatar storage column if missing
SET @has_avatar := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE table_schema = 'ora_db' AND table_name = 'users' AND column_name = 'avatar_path'
);

SET @sql := IF(@has_avatar = 0,
  'ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) NULL AFTER password',
  'SELECT 1'
);

PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

  