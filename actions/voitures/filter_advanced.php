<?php
// actions/voitures/filter_advanced.php
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');

$marque_id = isset($_GET['marque_id']) ? (int)$_GET['marque_id'] : 0;
$categorie_id = isset($_GET['categorie_id']) ? (int)$_GET['categorie_id'] : 0;
$carburant = trim($_GET['carburant'] ?? '');
$transmission = trim($_GET['transmission'] ?? '');
$min = isset($_GET['min']) ? (float)$_GET['min'] : 0;
$max = isset($_GET['max']) ? (float)$_GET['max'] : 0;

$where = [];
$params = [];

if ($marque_id > 0) {
    $where[] = "marque_id = :marque_id";
    $params[':marque_id'] = $marque_id;
}
if ($categorie_id > 0) {
    $where[] = "categorie_id = :categorie_id";
    $params[':categorie_id'] = $categorie_id;
}
if ($carburant !== '') {
    $where[] = "carburant = :carburant";
    $params[':carburant'] = $carburant;
}
if ($transmission !== '') {
    $where[] = "transmission = :transmission";
    $params[':transmission'] = $transmission;
}
if ($min > 0) {
    $where[] = "prix_jour >= :min";
    $params[':min'] = $min;
}
if ($max > 0) {
    $where[] = "prix_jour <= :max";
    $params[':max'] = $max;
}

$sql = "SELECT * FROM voitures";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$db = (new Database())->connect_Db();
$stmt = $db->prepare($sql);
$stmt->execute($params);

echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
