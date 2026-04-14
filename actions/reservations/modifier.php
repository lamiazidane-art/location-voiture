<?php
// actions/reservations/modifier.php
session_start();
require_once __DIR__ . '/../../controllers/ReservationController.php';

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    $_SESSION["error"] = "ID de réservation invalide";
    header("Location: ../../views/admin/reservations/index.php");
    exit;
}

$controller = new ReservationController();
$controller->modifierStatut($id);
