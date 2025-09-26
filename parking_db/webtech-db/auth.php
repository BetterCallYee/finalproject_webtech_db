<?php
session_start();

function is_logged_in(): bool {
    return isset($_SESSION['driver_id'], $_SESSION['role']);
}

function is_admin(): bool {
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function require_admin(): void {
    if (!is_admin()) {
        http_response_code(403);
        echo "<h3>403 Forbidden</h3><p>You do not have permission to view this page.</p>";
        exit;
    }
}
