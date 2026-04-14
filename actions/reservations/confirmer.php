<?php
// actions/reservations/confirmer.php
session_start();
require_once __DIR__ . '/../../controllers/ReservationController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../../views/admin/reservations/index.php");
    exit;
}

// Check admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    $_SESSION["error"] = "Accès non autorisé";
    header("Location: ../../index.php");
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
if ($id <= 0) {
    $_SESSION["error"] = "ID de réservation invalide";
    header("Location: ../../views/admin/reservations/index.php");
    exit;
}

$_POST['statut'] = 'confirmee';
$controller = new ReservationController();
$controller->modifierStatut($id);
header("Location: ../../views/admin/reservations/index.php");
exit;
