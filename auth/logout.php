<?php
/**
 * Session Termination - Manga Automobiles
 * Enterprise Edition
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_helper.php';

start_secure_session();

if (isset($_SESSION['user_email'])) {
    try {
        $log_stmt = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
        $log_stmt->execute([$_SESSION['user_email'], "User Signed Out", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
    } catch (Exception $e) {
        error_log("Logout log error: " . $e->getMessage());
    }
}

revoke_current_session();

start_secure_session();
set_flash_message('success', 'You have been successfully signed out.');
redirect('/MangaAutos/auth/login.php');
