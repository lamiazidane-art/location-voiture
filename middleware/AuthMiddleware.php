<?php
// middleware/AuthMiddleware.php

function Dashboard_admin_check_roleConnect() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Vérifier si l'utilisateur est connecté
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
        header('Location: /location/views/auth/login.php');
        exit();
    }
    
    // Vérifier si c'est un admin
    $isAdmin = false;
    
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        $isAdmin = true;
    }
    
    if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
        $isAdmin = true;
    }
    
    if (!$isAdmin) {
        header('Location: /location/index.php');
        exit();
    }
    
    return true;
}

// Fonction pour vérifier simplement si l'utilisateur est connecté
function checkUserLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
        header('Location: /location/views/auth/login.php');
        exit();
    }
    
    return true;
}
?>
