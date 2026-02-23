-- ============================================================
-- STEP 1: Run this first
-- Widen LogType column to support 'ABSENT'
-- ============================================================
ALTER TABLE AttendanceLogs MODIFY LogType VARCHAR(10) NOT NULL;
