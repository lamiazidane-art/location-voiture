<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Reservation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . SITE_URL);
    exit;
}

$code = trim($_POST['code'] ?? '');

if (empty($code)) {
    $_SESSION['error'] = "Code de réservation manquant";
    header("Location: " . SITE_URL . "views/reservations/track.php");
    exit;
}

$reservationModel = new Reservation();

// Vérifier que la réservation existe et appartient à un guest
$reservation = $reservationModel->getReservationByCode($code);

if (!$reservation || !$reservation['is_guest']) {
    $_SESSION['error'] = "Réservation introuvable";
    header("Location: " . SITE_URL . "views/reservations/track.php");
    exit;
}

// Annuler la réservation
if ($reservationModel->cancelReservationByCode($code)) {
    $_SESSION['success'] = "Votre réservation a été annulée avec succès";
} else {
    $_SESSION['error'] = "Erreur lors de l'annulation";
}

header("Location: " . SITE_URL . "views/reservations/track.php?code=" . urlencode($code));
exit;
?>
