-- Run this in phpMyAdmin SQL Tab (rfid_attendancesystem)
-- This widens the LogType column to fit 'ABSENT' 

ALTER TABLE AttendanceLogs MODIFY LogType VARCHAR(10) NOT NULL;

-- Then update the live view to handle ABSENT flag properly

CREATE OR REPLACE VIEW vwEmployeeCurrentStatus AS
SELECT 
    e.EmployeeID,
    CONCAT(e.FirstName, ' ', e.LastName) AS FullName,
    e.Department,
    e.Position,
    e.ProfilePicture,
    (SELECT MAX(LogTime) FROM AttendanceLogs 
     WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = CURDATE()) AS LastLogTime,
    (SELECT Remarks FROM AttendanceLogs 
     WHERE EmployeeID = e.EmployeeID 
     AND Status = 'Valid'
     ORDER BY LogTime DESC LIMIT 1) AS LastRemarks,
    e.CurrentStatus AS OverrideStatus,
    CASE 
        WHEN e.CurrentStatus NOT IN ('NORMAL', 'ABSENT') THEN e.CurrentStatus
        ELSE COALESCE(
            (SELECT 
                CASE 
                    WHEN LogType = 'ABSENT'                          THEN 'ABSENT'
                    WHEN LogType = 'OUT' AND Remarks LIKE 'Early Out%' THEN 'EARLY OUT'
                    ELSE LogType
                END
             FROM AttendanceLogs 
             WHERE EmployeeID = e.EmployeeID 
               AND DATE(LogTime) = CURDATE()
               AND Status = 'Valid'
             ORDER BY 
                CASE WHEN LogType = 'ABSENT' THEN 1 ELSE 0 END DESC,
                LogTime DESC 
             LIMIT 1),
            'OUT'
        )
    END AS CurrentStatus
FROM Employees e
WHERE e.IsActive = 1;

-- Also add the LastResetDate column to SystemSettings if not yet present
ALTER TABLE SystemSettings ADD COLUMN IF NOT EXISTS LastResetDate DATE;
