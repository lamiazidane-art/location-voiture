<?php
// actions/voitures/filter_by_carburant.php
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');
$carburant = trim($_GET['carburant'] ?? '');

if ($carburant === '') {
    echo json_encode(['success' => false, 'message' => 'Carburant invalide']);
    exit;
}

$db = (new Database())->connect_Db();
$stmt = $db->prepare("SELECT * FROM voitures WHERE carburant = :carburant");
$stmt->bindParam(':carburant', $carburant);
$stmt->execute();

echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
