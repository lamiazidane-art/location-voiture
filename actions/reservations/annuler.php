<?php
// actions/reservations/annuler.php
session_start();
require_once __DIR__ . '/../../controllers/ReservationController.php';

$id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
if ($id <= 0) {
    $_SESSION["error"] = "ID de réservation invalide";
    header("Location: ../../views/reservations/mes_reservations.php");
    exit;
}

$controller = new ReservationController();
$controller->annuler($id);
