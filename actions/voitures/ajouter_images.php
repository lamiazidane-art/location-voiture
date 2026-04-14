<?php
// actions/voitures/ajouter_images.php
session_start();
require_once __DIR__ . '/../../models/Voiture.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../../views/admin/voitures/index.php");
    exit;
}

$voiture_id = isset($_GET['voiture_id']) ? (int)$_GET['voiture_id'] : 0;
if ($voiture_id <= 0) {
    $_SESSION["error"] = "ID de voiture invalide";
    header("Location: ../../views/admin/voitures/index.php");
    exit;
}

$files = $_FILES['images'] ?? null;
if (!$files || empty($files['name'][0])) {
    $_SESSION["error"] = "Aucune image sélectionnée";
    header("Location: ../../views/admin/voitures/index.php?edit=" . $voiture_id);
    exit;
}

$uploadDir = dirname(__DIR__, 2) . '/assets/uploads/voitures/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg', 'image/webp'];
$maxSize = 5 * 1024 * 1024;

$voitureModel = new Voiture();
$added = 0;

$fileCount = count($files['name']);
for ($i = 0; $i < $fileCount; $i++) {
    if ($files['error'][$i] !== UPLOAD_ERR_OK) {
        continue;
    }
    if (!in_array($files['type'][$i], $allowedTypes)) {
        continue;
    }
    if ($files['size'][$i] > $maxSize) {
        continue;
    }

    $extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
    $filename = uniqid('car_') . '.' . $extension;
    $uploadPath = $uploadDir . $filename;

    if (move_uploaded_file($files['tmp_name'][$i], $uploadPath)) {
        $voitureModel->ajouterImage($voiture_id, '/assets/uploads/voitures/' . $filename, 0);
        $added++;
    }
}

if ($added > 0) {
    $_SESSION["success"] = "Images ajoutées avec succès";
} else {
    $_SESSION["error"] = "Aucune image n'a été ajoutée";
}

header("Location: ../../views/admin/voitures/index.php?edit=" . $voiture_id);
exit;
