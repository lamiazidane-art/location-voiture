<?php
// actions/auth/check-auth.php
session_start();
header('Content-Type: application/json');

echo json_encode([
    'logged_in' => isset($_SESSION['user_id']) || isset($_SESSION['user']),
    'role' => $_SESSION['user_role'] ?? ($_SESSION['user']['role'] ?? null)
]);
