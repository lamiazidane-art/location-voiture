<?php
// actions/voitures/supprimer_image.php
session_start();
require_once __DIR__ . '/../../models/Voiture.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../../views/admin/voitures/index.php");
    exit;
}

$image_id = isset($_GET['image_id']) ? (int)$_GET['image_id'] : 0;
$voiture_id = isset($_GET['voiture_id']) ? (int)$_GET['voiture_id'] : 0;

if ($image_id <= 0 || $voiture_id <= 0) {
    $_SESSION["error"] = "Paramètres invalides";
    header("Location: ../../views/admin/voitures/index.php?edit=" . $voiture_id);
    exit;
}

$voitureModel = new Voiture();
$image = $voitureModel->getImageById($image_id);
if ($image && !empty($image['image_path'])) {
    $file_path = dirname(__DIR__, 2) . $image['image_path'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
}

$voitureModel->supprimerImage($image_id);
$_SESSION["success"] = "Image supprimée avec succès";

header("Location: ../../views/admin/voitures/index.php?edit=" . $voiture_id);
exit;
