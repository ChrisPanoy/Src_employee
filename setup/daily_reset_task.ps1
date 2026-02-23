# daily_reset_task.ps1
# Windows Task Scheduler Setup Script
# Run this ONCE in PowerShell as Administrator

$phpPath   = "C:\xamppneww\php\php.exe"
$scriptPath = "C:\xamppneww\htdocs\ATTENDANCE\core\cron_daily_reset.php"
$taskName  = "ATTENDANCE_DailyReset"
$triggerTime = "23:59"

# Remove any old version of the task
Unregister-ScheduledTask -TaskName $taskName -Confirm:$false -ErrorAction SilentlyContinue

# Create the action: php.exe cron_daily_reset.php --force
$action  = New-ScheduledTaskAction -Execute $phpPath -Argument "$scriptPath --force"

# Create the trigger: daily at 23:59
$trigger = New-ScheduledTaskTrigger -Daily -At $triggerTime

# Run as SYSTEM account so it works with no user logged in
$principal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest

# Settings
$settings = New-ScheduledTaskSettingsSet `
    -ExecutionTimeLimit (New-TimeSpan -Hours 1) `
    -MultipleInstances IgnoreNew `
    -StartWhenAvailable

Register-ScheduledTask `
    -TaskName   $taskName `
    -Action     $action `
    -Trigger    $trigger `
    -Principal  $principal `
    -Settings   $settings `
    -Description "Auto daily reset and absence marking for RFID Attendance System"

Write-Host "Task '$taskName' registered successfully. Runs daily at $triggerTime."
