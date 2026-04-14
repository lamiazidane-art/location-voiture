<?php
// actions/voitures/supprimer.php
session_start();
require_once "../../controllers/VoitureController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../index.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);

if ($id <= 0) {
    $_SESSION["error"] = "ID de voiture invalide";
    header("Location: ../index.php");
    exit;
}

$controller = new VoituresController();
$controller->delete();
?>
