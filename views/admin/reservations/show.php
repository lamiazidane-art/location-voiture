<?php
// Admin Reservation Details Page
session_start();
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once dirname(__DIR__, 3) . '/models/Reservation.php';
require_once dirname(__DIR__, 3) . '/models/Voiture.php';
require_once dirname(__DIR__, 3) . '/models/User.php';
require_once dirname(__DIR__, 3) . '/middleware/AdminMiddleware.php';

// Check admin role
if ($_SESSION['role'] !== 'admin') {
    $_SESSION["error"] = "Accès non autorisé";
    header("Location: " . SITE_URL . "index.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION["error"] = "ID de réservation invalide";
    header("Location: " . SITE_URL . "views/admin/reservations/index.php");
    exit;
}

$reservationModel = new Reservation();
$voitureModel = new Voiture();
$userModel = new User();

$reservation = $reservationModel->getReservationById($id);
if (!$reservation) {
    $_SESSION["error"] = "Réservation introuvable";
    header("Location: " . SITE_URL . "views/admin/reservations/index.php");
    exit;
}

$voiture = $voitureModel->getVoitureById($reservation['voiture_id']);
$user = $userModel->getUserById($reservation['user_id']);

$page_title = "Détails de la réservation #" . $id;
include dirname(__DIR__, 2) . '/layouts/header.php';

$statuts = [
    'en_attente' => ['label' => 'En attente', 'color' => '#FF9800'],
    'confirmee' => ['label' => 'Confirmée', 'color' => '#4CAF50'],
    'annulee' => ['label' => 'Annulée', 'color' => '#EF4444'],
    'completed' => ['label' => 'Complétée', 'color' => '#0277BD']
];

$currentStatus = $statuts[$reservation['statut']] ?? ['label' => $reservation['statut'], 'color' => '#999'];
?>

<section class="admin-content">
    <div class="breadcrumb-nav">
        <a href="<?= SITE_URL ?>views/admin/reservations/index.php">
            <i class="fas fa-arrow-left"></i> Retour aux réservations
        </a>
    </div>

    <div class="detail-container">
        <div class="detail-header">
            <div class="header-title">
                <h1>Réservation #<?= $reservation['id'] ?></h1>
                <span class="status-badge" style="background-color: <?= $currentStatus['color'] ?>40; color: <?= $currentStatus['color'] ?>;">
                    <?= $currentStatus['label'] ?>
                </span>
            </div>
            <div class="header-actions">
                <?php if ($reservation['statut'] === 'en_attente'): ?>
                    <a href="<?= SITE_URL ?>actions/reservations/confirmer.php?id=<?= $reservation['id'] ?>" 
                       class="btn-action-primary">
                        <i class="fas fa-check"></i> Confirmer
                    </a>
                <?php endif; ?>
                <?php if ($reservation['statut'] !== 'annulee'): ?>
                    <a href="<?= SITE_URL ?>actions/reservations/annuler.php?id=<?= $reservation['id'] ?>" 
                       class="btn-action-danger"
                       onclick="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="details-grid">
            <!-- Client Information -->
            <div class="info-card">
                <h3><i class="fas fa-user"></i> Informations du client</h3>
                <div class="info-content">
                    <div class="info-row">
                        <label>Prénom et Nom</label>
                        <p><?= htmlspecialchars(($reservation['prenom'] ?? '') . ' ' . ($reservation['nom'] ?? '')) ?></p>
                    </div>
                    <div class="info-row">
                        <label>Email</label>
                        <p><a href="mailto:<?= htmlspecialchars($reservation['email'] ?? '') ?>"><?= htmlspecialchars($reservation['email'] ?? '') ?></a></p>
                    </div>
                    <div class="info-row">
                        <label>Téléphone</label>
                        <p><?= htmlspecialchars($user['telephone'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>

            <!-- Vehicle Information -->
            <div class="info-card">
                <h3><i class="fas fa-car"></i> Véhicule</h3>
                <div class="info-content">
                    <div class="info-row">
                        <label>Modèle</label>
                        <p><?= htmlspecialchars($reservation['modele'] ?? 'N/A') ?></p>
                    </div>
                    <div class="info-row">
                        <label>Marque</label>
                        <p><?= htmlspecialchars($voiture['marque'] ?? 'N/A') ?></p>
                    </div>
                    <div class="info-row">
                        <label>Immatriculation</label>
                        <p><?= htmlspecialchars($voiture['immatriculation'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>

            <!-- Reservation Dates -->
            <div class="info-card">
                <h3><i class="fas fa-calendar"></i> Dates de réservation</h3>
                <div class="info-content">
                    <div class="info-row">
                        <label>Date de début</label>
                        <p><?= date('d/m/Y', strtotime($reservation['date_debut'])) ?></p>
                    </div>
                    <div class="info-row">
                        <label>Date de fin</label>
                        <p><?= date('d/m/Y', strtotime($reservation['date_fin'])) ?></p>
                    </div>
                    <div class="info-row">
                        <label>Durée</label>
                        <p><?php 
                            $start = new DateTime($reservation['date_debut']);
                            $end = new DateTime($reservation['date_fin']);
                            $interval = $start->diff($end);
                            echo $interval->days . ' jour' . ($interval->days > 1 ? 's' : '');
                        ?></p>
                    </div>
                </div>
            </div>

            <!-- Locations -->
            <div class="info-card">
                <h3><i class="fas fa-map-marker-alt"></i> Lieux</h3>
                <div class="info-content">
                    <div class="info-row">
                        <label>Prise en charge</label>
                        <p><?= htmlspecialchars($reservation['lieuPriseEnCharge'] ?? 'N/A') ?></p>
                    </div>
                    <div class="info-row">
                        <label>Retour</label>
                        <p><?= htmlspecialchars($reservation['lieuRetour'] ?? 'N/A') ?></p>
                    </div>
                    <div class="info-row">
                        <label>But de la location</label>
                        <p><?= htmlspecialchars($reservation['but_location'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>

            <!-- Pricing -->
            <div class="info-card">
                <h3><i class="fas fa-money-bill"></i> Tarification</h3>
                <div class="info-content">
                    <div class="info-row">
                        <label>Prix par jour</label>
                        <p><?= number_format($voiture['prix_jour'] ?? 0, 2, ',', ' ') ?> Da</p>
                    </div>
                    <div class="info-row">
                        <label>Prix total</label>
                        <p class="price-total"><?= isset($reservation['prix_total']) ? number_format($reservation['prix_total'], 2, ',', ' ') : 'N/A' ?> Da</p>
                    </div>
                </div>
            </div>

            <!-- Reservation Status -->
            <div class="info-card">
                <h3><i class="fas fa-info-circle"></i> Statut</h3>
                <div class="info-content">
                    <div class="info-row">
                        <label>Statut actuel</label>
                        <span class="status-badge-large" style="background-color: <?= $currentStatus['color'] ?>40; color: <?= $currentStatus['color'] ?>;">
                            <?= $currentStatus['label'] ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.admin-content {
    padding: 40px 20px;
    background-color: var(--bg-light);
    min-height: calc(100vh - var(--header-height));
}

.breadcrumb-nav {
    margin-bottom: 24px;
}

.breadcrumb-nav a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--primary);
    text-decoration: none;
    font-weight: 500;
    transition: all 0.2s ease;
}

.breadcrumb-nav a:hover {
    gap: 12px;
    color: var(--primary-dark);
}

.detail-container {
    max-width: 1200px;
    margin: 0 auto;
}

.detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
    padding: 24px;
    border-radius: 12px;
    margin-bottom: 32px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.header-title {
    display: flex;
    align-items: center;
    gap: 16px;
}

.header-title h1 {
    font-size: 1.8rem;
    color: var(--text-black);
}

.header-actions {
    display: flex;
    gap: 12px;
}

.btn-action-primary,
.btn-action-danger {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}

.btn-action-primary {
    background-color: #4CAF50;
    color: white;
}

.btn-action-primary:hover {
    background-color: #45a049;
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(76, 175, 80, 0.3);
}

.btn-action-danger {
    background-color: #EF4444;
    color: white;
}

.btn-action-danger:hover {
    background-color: #DC2626;
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(239, 68, 68, 0.3);
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.info-card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border-left: 4px solid var(--primary);
}

.info-card h3 {
    font-size: 1.1rem;
    color: var(--text-black);
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.info-card h3 i {
    color: var(--primary);
}

.info-content {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.info-row {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.info-row label {
    font-size: 0.85rem;
    color: var(--text-medium);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-row p {
    font-size: 1rem;
    color: var(--text-dark);
    font-weight: 500;
}

.info-row a {
    color: var(--primary);
    text-decoration: none;
    transition: color 0.2s ease;
}

.info-row a:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.price-total {
    font-size: 1.3rem !important;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.status-badge-large {
    display: inline-block;
    padding: 10px 16px;
    border-radius: 24px;
    font-size: 0.95rem;
    font-weight: 600;
}

@media (max-width: 768px) {
    .admin-content {
        padding: 20px 12px;
    }

    .detail-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 16px;
    }

    .header-actions {
        width: 100%;
    }

    .btn-action-primary,
    .btn-action-danger {
        flex: 1;
        justify-content: center;
    }

    .details-grid {
        grid-template-columns: 1fr;
    }

    .header-title h1 {
        font-size: 1.5rem;
    }
}
</style>

<?php include dirname(__DIR__, 2) . '/layouts/footer.php'; ?>