-- ============================================================
-- STEP 2: Run this second
-- Add LastResetDate column (compatible with all MariaDB versions)
-- ============================================================
ALTER TABLE SystemSettings ADD LastResetDate DATE;
