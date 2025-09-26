<?php
$config = require __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
  session_name($config['app']['session_name']);
  session_start();
}
function current_user() { return $_SESSION['user'] ?? null; }
function require_login() {
  if (!current_user()) {
    header("Location: login.php"); exit;
  }
}
function require_admin() {
  if (!current_user() || (current_user()['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Forbidden"; exit;
  }
}
