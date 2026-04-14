<?php
session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Reservation.php';
require_once __DIR__ . '/../../models/Voiture.php';
require_once __DIR__ . '/../../models/Marque.php';
require_once __DIR__ . '/../../models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . SITE_URL);
    exit;
}

// Préparation des données
$nom = trim($_POST['prenom'] ?? '') . ' ' . trim($_POST['nom'] ?? '');
$email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$telephone = trim($_POST['telephone'] ?? '');
$voiture_id = (int)($_POST['voiture_id'] ?? 0);
$date_debut = $_POST['date_debut'] ?? '';
$date_fin = $_POST['date_fin'] ?? '';
$lieu_prise = trim($_POST['lieuPriseEnCharge'] ?? '');
$lieu_retour = trim($_POST['lieuRetour'] ?? '');
$but_location = $_POST['but_location'] ?? '';

try {
    // Validation basique
    $errors = [];

    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "L'email est invalide";
    if (empty($telephone)) $errors[] = "Le téléphone est requis";
    if (empty($voiture_id)) $errors[] = "La voiture est requise";
    if (empty($date_debut) || empty($date_fin)) $errors[] = "Les dates sont requises";
    if (strtotime($date_fin) <= strtotime($date_debut)) $errors[] = "La date de fin doit être après la date de début";
    if (empty($lieu_prise) || empty($lieu_retour)) $errors[] = "Les lieux de prise et retour sont requis";

    // S'il y a des erreurs, rediriger avec message
    if (!empty($errors)) {
        $_SESSION['booking_errors'] = $errors;
        header("Location: " . SITE_URL . "views/voitures/show.php?id=$voiture_id");
        exit;
    }

    // Récupérer les informations de la voiture pour le prix
    $voitureModel = new Voiture();
    $voiture = $voitureModel->getVoitureById($voiture_id);

    if (!$voiture) {
        $_SESSION['booking_errors'] = ["Véhicule introuvable"];
        header("Location: " . SITE_URL . "views/voitures/index.php");
        exit;
    }

    // VÉRIFIER LA DISPONIBILITÉ POUR LES DATES
    $isAvailable = $voitureModel->isAvailableForDates($voiture_id, $date_debut, $date_fin);
    if (!$isAvailable) {
        $error_msg = "Cette voiture n'est pas disponible pour les dates demandées. Veuillez choisir d'autres dates ou une autre voiture.";
        $_SESSION['booking_errors'] = [$error_msg];
        header("Location: " . SITE_URL . "views/voitures/show.php?id=$voiture_id");
        exit;
    }

    // Fetch marque name if marque_id exists
    if (!empty($voiture['marque_id'])) {
        $marqueModel = new Marque();
        $marqueData = $marqueModel->getMarqueId($voiture['marque_id']);
        $voiture['marque'] = $marqueData ? $marqueData['nom'] : 'N/A';
    } else {
        $voiture['marque'] = 'N/A';
    }

    // Calculer le prix total
    $prixParJour = $voiture['prix_jour'];
    $dateDebut = new DateTime($date_debut);
    $dateFin = new DateTime($date_fin);
    $nbJours = $dateFin->diff($dateDebut)->days;
    $prixTotal = $prixParJour * max(1, $nbJours);
    
    // Créer la réservation
    $reservationModel = new Reservation();
    $result = $reservationModel->addGuestReservation(
        $nom,
        $email,
        $telephone,
        $voiture_id,
        $date_debut,
        $date_fin,
        $lieu_prise,
        $lieu_retour,
        $but_location,
        $prixTotal
    );

    if ($result['success']) {
        $code = $result['code'];
        $id = $result['id'];
        
        // Envoyer l'email de confirmation
        sendReservationConfirmationEmail($nom, $email, $code, $voiture, $date_debut, $date_fin, $prixTotal);
        
        // Rediriger vers la page de confirmation
        $redirect_url = SITE_URL . "views/reservations/confirmation.php?code=$code&id=$id";
        header("Location: " . $redirect_url);
        exit;
    } else {
        $_SESSION['booking_errors'] = [$result['error'] ?? "Erreur lors de la création de la réservation"];
        header("Location: " . SITE_URL . "views/voitures/show.php?id=$voiture_id");
        exit;
    }
} catch (Exception $e) {
    $_SESSION['booking_errors'] = ["Erreur: " . $e->getMessage()];
    header("Location: " . SITE_URL . "views/voitures/show.php?id=$voiture_id");
    exit;
}

// ========== FONCTION D'ENVOI EMAIL ==========
function sendReservationConfirmationEmail($nom, $email, $code, $voiture, $dateDebut, $dateFin, $prixTotal) {
    $subject = "Confirmation de réservation - Code: $code";
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; background: #f8f9fa; }
            .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { border-bottom: 3px solid #5578a0; padding-bottom: 20px; margin-bottom: 20px; }
            .header h1 { color: #5578a0; margin: 0; }
            .code-box { background: #f0f5fa; border-left: 4px solid #5578a0; padding: 20px; margin: 20px 0; }
            .code-box .label { font-size: 12px; color: #666; text-transform: uppercase; font-weight: bold; }
            .code-box .code { font-size: 28px; font-weight: bold; color: #5578a0; letter-spacing: 2px; }
            .details { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
            .details-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0e0e0; }
            .details-row:last-child { border-bottom: none; }
            .label { color: #666; font-weight: bold; }
            .value { color: #333; }
            .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0; color: #999; font-size: 12px; }
            .btn { display: inline-block; background: #5578a0; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin-top: 15px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>✓ Réservation Confirmée</h1>
            </div>
            
            <p>Bonjour <strong>$nom</strong>,</p>
            
            <p>Votre réservation a été enregistrée avec succès! Veuillez conserver le code ci-dessous pour suivre votre réservation.</p>
            
            <div class='code-box'>
                <div class='label'>Votre code de réservation:</div>
                <div class='code'>$code</div>
                <p style='margin: 10px 0 0 0; color: #666; font-size: 12px;'>Conservez ce code pour annuler ou modifier votre réservation</p>
            </div>
            
            <h3>Détails de votre réservation:</h3>
            <div class='details'>
                <div class='details-row'>
                    <span class='label'>Véhicule:</span>
                    <span class='value'>" . htmlspecialchars($voiture['marque'] . ' ' . $voiture['modele']) . "</span>
                </div>
                <div class='details-row'>
                    <span class='label'>Date de départ:</span>
                    <span class='value'>" . date('d/m/Y', strtotime($dateDebut)) . "</span>
                </div>
                <div class='details-row'>
                    <span class='label'>Date de retour:</span>
                    <span class='value'>" . date('d/m/Y', strtotime($dateFin)) . "</span>
                </div>
                <div class='details-row'>
                    <span class='label'>Prix total:</span>
                    <span class='value' style='color: #5578a0; font-weight: bold;'>" . number_format($prixTotal, 2, ',', ' ') . " DA</span>
                </div>
            </div>
            
            <p style='margin: 20px 0;'>
                <a href='" . SITE_URL . "views/reservations/track.php?code=$code' class='btn'>Suivre ma réservation</a>
            </p>
            
            <p>Notre équipe examinera votre réservation et vous confirmera dans les 24 heures.</p>
            
            <div class='footer'>
                <p>Si vous avez des questions, veuillez répondre à cet email.</p>
                <p>© 2026 Location Voitures - Tous droits réservés</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: noreply@locationvoitures.com\r\n";
    
    mail($email, $subject, $message, $headers);
}
?>
