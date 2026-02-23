<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config.php';

// Refresh session name from DB to ensure it's always up to date
try {
    $stmt = $pdo->prepare("SELECT FullName FROM Admins WHERE AdminID = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $adminData = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($adminData) {
        $_SESSION['admin_name'] = $adminData['FullName'];
    }
} catch (Exception $e) {
    // Silently fail if DB error occurs
}
