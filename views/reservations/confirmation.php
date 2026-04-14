<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Reservation.php';
include __DIR__ . '/../../includes/header.php';

$code = $_GET['code'] ?? '';
$id = $_GET['id'] ?? '';

if (empty($code)) {
    header("Location: " . SITE_URL);
    exit;
}

$reservationModel = new Reservation();
$reservation = $reservationModel->getReservationByCode($code);

if (!$reservation) {
    header("Location: " . SITE_URL);
    exit;
}
?>

<section class="reservation-confirmation">
    <div class="section-content">
        <div class="confirmation-card">
            <div class="confirmation-header">
                <div class="success-icon">✓</div>
                <h1>Réservation Confirmée!</h1>
                <p>Votre réservation a été enregistrée avec succès</p>
            </div>

            <div class="confirmation-code">
                <p class="code-label">Votre code de réservation:</p>
                <div class="code-display">
                    <span id="reservationCode"><?= htmlspecialchars($code) ?></span>
                    <button onclick="copyCode()" class="btn-copy">
                        <i class="fas fa-copy"></i> Copier
                    </button>
                </div>
                <p class="code-hint">✓ Code envoyé à votre email: <strong><?= htmlspecialchars($reservation['email']) ?></strong></p>
            </div>

            <div class="confirmation-details">
                <h2>Détails de votre réservation</h2>
                
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="detail-label">Nom</span>
                        <span class="detail-value"><?= htmlspecialchars($reservation['nom'] ?? $reservation['prenom'] ?? 'N/A') ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Téléphone</span>
                        <span class="detail-value"><?= htmlspecialchars($reservation['telephone']) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Véhicule</span>
                        <span class="detail-value"><?= htmlspecialchars($reservation['marque'] . ' ' . $reservation['modele']) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date de départ</span>
                        <span class="detail-value"><?= date('d/m/Y', strtotime($reservation['date_debut'])) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date de retour</span>
                        <span class="detail-value"><?= date('d/m/Y', strtotime($reservation['date_fin'])) ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Statut</span>
                        <span class="detail-value status status-<?= strtolower(str_replace(' ', '-', $reservation['statut'])) ?>">
                            <?= htmlspecialchars($reservation['statut']) ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="confirmation-messages">
                <div class="message-box info">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Prochaines étapes:</strong>
                        <p>Notre équipe examinera votre réservation et vous confirmera dans les 24h par email.</p>
                    </div>
                </div>
                
                <div class="message-box">
                    <i class="fas fa-lock"></i>
                    <div>
                        <strong>Accédez à votre réservation:</strong>
                        <p>Utilisez votre code de réservation pour suivre le statut, modifier ou annuler votre réservation.</p>
                    </div>
                </div>
            </div>

            <div class="confirmation-actions">
                <a href="<?= SITE_URL ?>views/reservations/track.php?code=<?= urlencode($code) ?>" class="btn btn-primary">
                    <i class="fas fa-eye"></i> Suivre ma réservation
                </a>
                <a href="<?= SITE_URL ?>views/voitures/index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Continuer les achats
                </a>
            </div>
        </div>
    </div>
</section>

<script>
function copyCode() {
    const code = document.getElementById('reservationCode').textContent;
    navigator.clipboard.writeText(code).then(() => {
        const btn = event.target.closest('.btn-copy');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Copié!';
        setTimeout(() => {
            btn.innerHTML = originalText;
        }, 2000);
    });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>