<?php
// actions/voitures/set_primary.php
session_start();
require_once __DIR__ . '/../../models/Voiture.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../../views/admin/voitures/index.php");
    exit;
}

$image_id = isset($_POST['image_id']) ? (int)$_POST['image_id'] : 0;
$voiture_id = isset($_POST['voiture_id']) ? (int)$_POST['voiture_id'] : 0;

if ($image_id <= 0 || $voiture_id <= 0) {
    $_SESSION["error"] = "Paramètres invalides";
    header("Location: ../../views/admin/voitures/index.php?edit=" . $voiture_id);
    exit;
}

$voitureModel = new Voiture();
$voitureModel->definirImagePrincipale($voiture_id, $image_id);

$_SESSION["success"] = "Image principale mise à jour";
header("Location: ../../views/admin/voitures/index.php?edit=" . $voiture_id);
exit;
