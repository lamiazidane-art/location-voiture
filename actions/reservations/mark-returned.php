<?php
session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Reservation.php';
require_once __DIR__ . '/../../models/Voiture.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Vérifier que c'est un admin
$auth = new AuthMiddleware();
$user = $auth->isLoggedIn();

if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$reservation_id = (int)($_POST['reservation_id'] ?? 0);

if (empty($reservation_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Reservation ID required']);
    exit;
}

try {
    $reservationModel = new Reservation();
    $voitureModel = new Voiture();
    
    // Récupérer la réservation
    $query = new Database();
    $db = $query->connect_Db();
    $stmt = $db->prepare("SELECT voiture_id FROM reservations WHERE id = :id");
    $stmt->bindParam(':id', $reservation_id);
    $stmt->execute();
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reservation) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Reservation not found']);
        exit;
    }
    
    $voiture_id = $reservation['voiture_id'];
    
    // Mettre la réservation à "terminee"
    $reservationModel->updateReservationStatus($reservation_id, 'terminee');
    
    // Marquer la voiture comme disponible
    $voitureModel->markAsAvailable($voiture_id);
    
    echo json_encode(['success' => true, 'message' => 'Voiture marquée comme rendue']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
