-- Apply after 001_enrollment.sql. Existing records are preserved.
ALTER TABLE enrollment_items ADD COLUMN IF NOT EXISTS description VARCHAR(100) NULL;
-- Existing applications have no historical description snapshot; leave NULL.
