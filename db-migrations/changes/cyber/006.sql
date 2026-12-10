-- ECTVS: add awareness video URL to training modules

BEGIN;

ALTER TABLE training_module
  ADD COLUMN IF NOT EXISTS video_url VARCHAR(2048);

COMMIT;

