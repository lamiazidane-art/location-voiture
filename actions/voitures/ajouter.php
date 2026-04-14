<?php
// actions/voitures/ajouter.php
session_start();
require_once "../../controllers/VoitureController.php";


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../add.php");
    exit;
}

$controller = new VoituresController();
$controller->add();
?>
