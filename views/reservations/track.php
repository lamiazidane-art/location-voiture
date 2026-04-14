<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Reservation.php';
include __DIR__ . '/../../includes/header.php';

$reservationModel = new Reservation();
$reservations = [];
$searchMethod = '';
$showResults = false;

// Si des paramètres sont envoyés
if (!empty($_GET['code'])) {
    $code = trim($_GET['code']);
    $reservation = $reservationModel->getReservationByCode($code);
    if ($reservation) {
        $reservations[] = $reservation;
        $searchMethod = 'code';
        $showResults = true;
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['search_method'] ?? '';
    
    if ($method === 'code') {
        $code = trim($_POST['code'] ?? '');
        if (!empty($code)) {
            $reservation = $reservationModel->getReservationByCode($code);
            if ($reservation) {
                $reservations[] = $reservation;
            }
            $searchMethod = 'code';
            $showResults = true;
        }
    } elseif ($method === 'email_phone') {
        $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $telephone = trim($_POST['telephone'] ?? '');
        if (!empty($email) && !empty($telephone)) {
            $reservations = $reservationModel->getReservationsByEmailAndPhone($email, $telephone);
            $searchMethod = 'email_phone';
            $showResults = true;
        }
    }
}

// Fonction helper pour afficher le statut
function getStatusBadgeClass($statut) {
    $statut = strtolower($statut);
    if (strpos($statut, 'attente') !== false) return 'status-pending';
    if (strpos($statut, 'confirmée') !== false || strpos($statut, 'confirmed') !== false) return 'status-confirmed';
    if (strpos($statut, 'annulée') !== false) return 'status-cancelled';
    return 'status-default';
}

function getStatusIcon($statut) {
    $statut = strtolower($statut);
    if (strpos($statut, 'attente') !== false) return '⏳';
    if (strpos($statut, 'confirmée') !== false || strpos($statut, 'confirmed') !== false) return '✓';
    if (strpos($statut, 'annulée') !== false) return '✕';
    return '?';
}
?>

<section class="reservation-tracking">
    <div class="section-content">
        <div class="tracking-header">
            <h1>Suivre ma réservation</h1>
            <p>Entrez vos informations pour retrouver votre réservation</p>
        </div>

        <!-- Formulaire de recherche -->
        <div class="search-card">
            <form method="POST" class="search-form">
                <div class="tabs-search">
                    <label class="tab-option">
                        <input type="radio" name="search_method" value="code" checked onchange="toggleSearchMethod('code')">
                        <span>Par code de réservation</span>
                    </label>
                    <label class="tab-option">
                        <input type="radio" name="search_method" value="email_phone" onchange="toggleSearchMethod('email_phone')">
                        <span>Par email et téléphone</span>
                    </label>
                </div>

                <!-- Recherche par code -->
                <div id="code-search" class="search-method active">
                    <div class="form-group">
                        <label for="code">Code de réservation</label>
                        <input type="text" id="code" name="code" placeholder="Ex: BSM-8K3D91" maxlength="20">
                        <small>Format: BSM-XXXXXX</small>
                    </div>
                </div>

                <!-- Recherche par email et téléphone -->
                <div id="email-search" class="search-method">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" placeholder="votre@email.com">
                        </div>
                        <div class="form-group">
                            <label for="telephone">Téléphone</label>
                            <input type="tel" id="telephone" name="telephone" placeholder="0XXX XXX XXX">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-search">
                    <i class="fas fa-search"></i> Rechercher
                </button>
            </form>
        </div>

        <!-- Résultats -->
        <?php if ($showResults): ?>
            <div class="search-results">
                <?php if (empty($reservations)): ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>Aucune réservation trouvée</h3>
                        <p>Vérifiez vos informations et réessayez.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($reservations as $res): ?>
                        <div class="reservation-card">
                            <div class="card-header">
                                <div>
                                    <h3><?= htmlspecialchars($res['marque'] . ' ' . $res['modele']) ?></h3>
                                    <p class="code">Code: <strong><?= htmlspecialchars($res['code_reservation']) ?></strong></p>
                                </div>
                                <div class="status-badge <?= getStatusBadgeClass($res['statut']) ?>">
                                    <span class="icon"><?= getStatusIcon($res['statut']) ?></span>
                                    <span class="label"><?= htmlspecialchars($res['statut']) ?></span>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="details-row">
                                    <span class="label">Nom:</span>
                                    <span class="value"><?= htmlspecialchars($res['nom'] ?? $res['prenom'] ?? 'N/A') ?></span>
                                </div>
                                <div class="details-row">
                                    <span class="label">Email:</span>
                                    <span class="value"><?= htmlspecialchars($res['email']) ?></span>
                                </div>
                                <div class="details-row">
                                    <span class="label">Téléphone:</span>
                                    <span class="value"><?= htmlspecialchars($res['telephone']) ?></span>
                                </div>
                                <div class="details-row">
                                    <span class="label">Départ:</span>
                                    <span class="value"><?= date('d/m/Y', strtotime($res['date_debut'])) ?></span>
                                </div>
                                <div class="details-row">
                                    <span class="label">Retour:</span>
                                    <span class="value"><?= date('d/m/Y', strtotime($res['date_fin'])) ?></span>
                                </div>
                                <div class="details-row">
                                    <span class="label">Lieu de prise:</span>
                                    <span class="value"><?= htmlspecialchars($res['lieuPriseEnCharge']) ?></span>
                                </div>
                                <div class="details-row">
                                    <span class="label">Lieu de retour:</span>
                                    <span class="value"><?= htmlspecialchars($res['lieuRetour']) ?></span>
                                </div>
                                <div class="details-row highlight">
                                    <span class="label">Prix total:</span>
                                    <span class="value"><?= number_format($res['prix_total'], 2, ',', ' ') ?> DA</span>
                                </div>
                            </div>

                            <div class="card-actions">
                                <?php if (strtolower($res['statut']) !== 'annulée' && strtolower($res['statut']) !== 'confirmed'): ?>
                                    <form method="POST" action="<?= SITE_URL ?>actions/reservations/cancel-guest.php" style="display: inline;">
                                        <input type="hidden" name="code" value="<?= htmlspecialchars($res['code_reservation']) ?>">
                                        <button type="submit" class="btn btn-cancel" onclick="return confirm('Êtes-vous sûr?')">
                                            <i class="fas fa-times"></i> Annuler
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="<?= SITE_URL ?>views/voitures/index.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Retour
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
function toggleSearchMethod(method) {
    document.getElementById('code-search').classList.remove('active');
    document.getElementById('email-search').classList.remove('active');
    
    if (method === 'code') {
        document.getElementById('code-search').classList.add('active');
    } else {
        document.getElementById('email-search').classList.add('active');
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
