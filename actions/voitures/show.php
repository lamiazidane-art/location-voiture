<?php
// actions/voitures/show.php
session_start();
require_once "../../models/Voiture.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION["error"] = "ID de voiture invalide";
    header("Location: ../index.php");
    exit;
}

header('Content-Type: application/json');
$model = new Voiture();
$voiture = $model->getVoitureById($id);

if (!$voiture) {
    echo json_encode(['success' => false, 'message' => 'Voiture introuvable']);
    exit;
}

echo json_encode(['success' => true, 'voiture' => $voiture]);
?>
