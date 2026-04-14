<?php
// actions/voitures/filter_by_price.php
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');
$min = isset($_GET['min']) ? (float)$_GET['min'] : 0;
$max = isset($_GET['max']) ? (float)$_GET['max'] : 0;

if ($min <= 0 && $max <= 0) {
    echo json_encode(['success' => false, 'message' => 'Plage de prix invalide']);
    exit;
}

$db = (new Database())->connect_Db();

if ($min > 0 && $max > 0) {
    $stmt = $db->prepare("SELECT * FROM voitures WHERE prix_jour BETWEEN :min AND :max");
    $stmt->bindParam(':min', $min);
    $stmt->bindParam(':max', $max);
} elseif ($min > 0) {
    $stmt = $db->prepare("SELECT * FROM voitures WHERE prix_jour >= :min");
    $stmt->bindParam(':min', $min);
} else {
    $stmt = $db->prepare("SELECT * FROM voitures WHERE prix_jour <= :max");
    $stmt->bindParam(':max', $max);
}

$stmt->execute();
echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
