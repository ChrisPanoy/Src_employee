-- 1. Employees Table
CREATE TABLE Employees (
    EmployeeID INT AUTO_INCREMENT PRIMARY KEY,
    EmployeeCode VARCHAR(50) NOT NULL UNIQUE,
    FirstName VARCHAR(100) NOT NULL,
    LastName VARCHAR(100) NOT NULL,
    Department VARCHAR(100),
    Position VARCHAR(100),
    ProfilePicture TEXT,
    IsActive TINYINT(1) DEFAULT 1,
    CurrentStatus VARCHAR(50) DEFAULT 'NORMAL'
) ENGINE=InnoDB;

-- 2. RFIDTags Table (Enforced 1:1 Mapping)
CREATE TABLE RFIDTags (
    TagID INT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID INT NOT NULL UNIQUE,
    RFIDCode VARCHAR(50) NOT NULL UNIQUE,
    CONSTRAINT FK_RFIDTags_Employees FOREIGN KEY (EmployeeID) 
        REFERENCES Employees(EmployeeID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. AttendanceLogs Table
CREATE TABLE AttendanceLogs (
    LogID INT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID INT NOT NULL,
    LogTime DATETIME DEFAULT CURRENT_TIMESTAMP,
    LogType VARCHAR(3) NOT NULL,
    Status VARCHAR(20) DEFAULT 'Valid',
    Remarks TEXT,
    CONSTRAINT CHK_LogType CHECK (LogType IN ('IN', 'OUT')),
    CONSTRAINT FK_AttendanceLogs_Employees FOREIGN KEY (EmployeeID) 
        REFERENCES Employees(EmployeeID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Notifications Table (For Admin Approval)
CREATE TABLE Notifications (
    NotifID INT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID INT NOT NULL,
    LogID INT NULL,
    Type VARCHAR(50),
    Message TEXT,
    IsRead TINYINT(1) DEFAULT 0,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT FK_Notifications_Employees FOREIGN KEY (EmployeeID) 
        REFERENCES Employees(EmployeeID) ON DELETE CASCADE,
    CONSTRAINT FK_Notifications_Logs FOREIGN KEY (LogID) 
        REFERENCES AttendanceLogs(LogID) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. AdminLogs Table (Audit Trail)
CREATE TABLE AdminLogs (
    LogID INT AUTO_INCREMENT PRIMARY KEY,
    AdminID INT NOT NULL,
    EmployeeID INT NOT NULL,
    ActionType VARCHAR(100),
    OldStatus VARCHAR(50),
    NewStatus VARCHAR(50),
    Remarks TEXT,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. RejectedScans Table (Audit Rejections)
CREATE TABLE RejectedScans (
    RejectedID INT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID INT NOT NULL,
    RFIDCode VARCHAR(50),
    AttemptTime DATETIME DEFAULT CURRENT_TIMESTAMP,
    Reason VARCHAR(255),
    CONSTRAINT FK_RejectedScans_Employees FOREIGN KEY (EmployeeID) 
        REFERENCES Employees(EmployeeID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Admins Table
CREATE TABLE Admins (
    AdminID INT AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    FullName VARCHAR(100),
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert Default Admin (Password is 'admin123')
INSERT INTO Admins (Username, Password, FullName) 
VALUES ('admin', '$2y$10$O6v.0dIDLOf0/CjK4eO7nu5p7.sREdC.Q/SgHwW7r6J0JmUe8B8mC', 'System Administrator');

-- 7. SystemSettings Table
CREATE TABLE SystemSettings (
    SettingID INT AUTO_INCREMENT PRIMARY KEY,
    WorkStart TIME DEFAULT '08:00:00',
    WorkEnd TIME DEFAULT '17:00:00',
    AllowInStart TIME DEFAULT '06:00:00',
    AllowInEnd TIME DEFAULT '10:00:00',
    AllowOutStart TIME DEFAULT '16:00:00',
    AllowOutEnd TIME DEFAULT '19:00:00',
    GraceMinutes INT DEFAULT 15
) ENGINE=InnoDB;

-- 8. BillableHours Table (For Payroll Management)
CREATE TABLE BillableHours (
    BillableID INT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID INT NOT NULL,
    LogDate DATE NOT NULL,
    CalculatedSeconds INT DEFAULT 0,
    BillableHours DECIMAL(5,2) DEFAULT 0.00,
    IsManual TINYINT(1) DEFAULT 0,
    Remarks TEXT,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY (EmployeeID, LogDate),
    CONSTRAINT FK_BillableHours_Employees FOREIGN KEY (EmployeeID) 
        REFERENCES Employees(EmployeeID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. View for Real-Time Employee Status (Explicitly handles EARLY OUT)
CREATE OR REPLACE VIEW vwEmployeeCurrentStatus AS
SELECT 
    e.EmployeeID,
    CONCAT(e.FirstName, ' ', e.LastName) AS FullName,
    e.Department,
    e.Position,
    e.ProfilePicture,
    (SELECT MAX(LogTime) FROM AttendanceLogs WHERE EmployeeID = e.EmployeeID) AS LastLogTime,
    (SELECT Remarks FROM AttendanceLogs 
     WHERE EmployeeID = e.EmployeeID 
     AND Status = 'Valid'
     ORDER BY LogTime DESC LIMIT 1) AS LastRemarks,
    e.CurrentStatus AS OverrideStatus,
    CASE 
        WHEN e.CurrentStatus != 'NORMAL' THEN e.CurrentStatus
        ELSE COALESCE(
            (SELECT 
                CASE 
                    WHEN LogType = 'OUT' AND Remarks LIKE 'Early Out%' THEN 'EARLY OUT'
                    ELSE LogType 
                END
             FROM AttendanceLogs 
             WHERE EmployeeID = e.EmployeeID 
             AND Status = 'Valid'
             ORDER BY LogTime DESC LIMIT 1), 
            'OUT'
        )
    END AS CurrentStatus
FROM Employees e;

