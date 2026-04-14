<?php
// actions/voitures/filter_by_transmission.php
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');
$transmission = trim($_GET['transmission'] ?? '');

if ($transmission === '') {
    echo json_encode(['success' => false, 'message' => 'Transmission invalide']);
    exit;
}

$db = (new Database())->connect_Db();
$stmt = $db->prepare("SELECT * FROM voitures WHERE transmission = :transmission");
$stmt->bindParam(':transmission', $transmission);
$stmt->execute();

echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
