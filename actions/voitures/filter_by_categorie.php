<?php
// actions/voitures/filter_by_categorie.php
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');
$categorie_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($categorie_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Catégorie invalide']);
    exit;
}

$db = (new Database())->connect_Db();
$stmt = $db->prepare("SELECT * FROM voitures WHERE categorie_id = :id");
$stmt->bindParam(':id', $categorie_id);
$stmt->execute();

echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
