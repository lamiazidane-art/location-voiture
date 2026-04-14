<?php
// actions/voitures/filter_by_marque.php
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');
$marque_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($marque_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Marque invalide']);
    exit;
}

$db = (new Database())->connect_Db();
$stmt = $db->prepare("SELECT * FROM voitures WHERE marque_id = :id");
$stmt->bindParam(':id', $marque_id);
$stmt->execute();

echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
