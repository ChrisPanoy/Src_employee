-- ============================================================
-- Add missing status schedule columns to Employees table
-- ============================================================

ALTER TABLE Employees 
ADD COLUMN StatusStartTime DATETIME NULL AFTER CurrentStatus,
ADD COLUMN StatusEndTime DATETIME NULL AFTER StatusStartTime;
