-- Run this in phpMyAdmin SQL tab to update the live status view
-- to properly reflect ABSENT status from automated daily logs

CREATE OR REPLACE VIEW vwEmployeeCurrentStatus AS
SELECT 
    e.EmployeeID,
    CONCAT(e.FirstName, ' ', e.LastName) AS FullName,
    e.Department,
    e.Position,
    e.ProfilePicture,
    (SELECT MAX(LogTime) FROM AttendanceLogs WHERE EmployeeID = e.EmployeeID AND DATE(LogTime) = CURDATE()) AS LastLogTime,
    (SELECT Remarks FROM AttendanceLogs 
     WHERE EmployeeID = e.EmployeeID 
     AND Status = 'Valid'
     ORDER BY LogTime DESC LIMIT 1) AS LastRemarks,
    e.CurrentStatus AS OverrideStatus,
    CASE 
        -- Manual overrides take priority (TRAVEL, BUSINESS, OUTSIDE, etc.)
        WHEN e.CurrentStatus NOT IN ('NORMAL', 'ABSENT') THEN e.CurrentStatus
        
        -- Check today's logs (ordered by priority)
        ELSE COALESCE(
            (SELECT 
                CASE 
                    WHEN LogType = 'ABSENT' THEN 'ABSENT'
                    WHEN LogType = 'OUT' AND Remarks LIKE 'Early Out%' THEN 'EARLY OUT'
                    ELSE LogType   -- Returns 'IN' or 'OUT'
                END
             FROM AttendanceLogs 
             WHERE EmployeeID = e.EmployeeID 
             AND DATE(LogTime) = CURDATE()
             AND Status = 'Valid'
             ORDER BY 
                -- ABSENT gets highest sort (shown last = most recent override)
                CASE WHEN LogType = 'ABSENT' THEN 1 ELSE 0 END DESC,
                LogTime DESC 
             LIMIT 1),
            -- Default: No logs today yet = OUT (daemon runs at 23:59 to mark ABSENT)
            'OUT'
        )
    END AS CurrentStatus
FROM Employees e
WHERE e.IsActive = 1;
