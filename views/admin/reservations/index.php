<?php
// Admin Reservations List Page
session_start();
require_once dirname(__DIR__, 3) . '/config/config.php';
require_once dirname(__DIR__, 3) . '/models/Reservation.php';
require_once dirname(__DIR__, 3) . '/middleware/AdminMiddleware.php';

// Check admin role
if ($_SESSION['role'] !== 'admin') {
    $_SESSION["error"] = "Accès non autorisé";
    header("Location: " . SITE_URL . "index.php");
    exit;
}

$reservationModel = new Reservation();
$reservations = $reservationModel->getAllReservations();

$page_title = "Gestion des Réservations";
include dirname(__DIR__, 2) . '/layouts/header.php';
?>

<section class="admin-content">
    <div class="page-header">
        <div class="header-top">
            <h1><i class="fas fa-calendar-check"></i> Gestion des Réservations</h1>
            <p>Gérez et suivez toutes les réservations des clients</p>
        </div>
        <div class="header-stats">
            <div class="stat-box">
                <span class="stat-number"><?= count($reservations) ?></span>
                <span class="stat-label">Réservations totales</span>
            </div>
            <div class="stat-box pending">
                <span class="stat-number"><?= count(array_filter($reservations, fn($r) => $r['statut'] === 'en_attente')) ?></span>
                <span class="stat-label">En attente</span>
            </div>
            <div class="stat-box confirmed">
                <span class="stat-number"><?= count(array_filter($reservations, fn($r) => $r['statut'] === 'confirmee')) ?></span>
                <span class="stat-label">Confirmées</span>
            </div>
            <div class="stat-box cancelled">
                <span class="stat-number"><?= count(array_filter($reservations, fn($r) => $r['statut'] === 'annulee')) ?></span>
                <span class="stat-label">Annulées</span>
            </div>
        </div>
    </div>

    <div class="content-card">
        <?php if (empty($reservations)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>Aucune réservation</h3>
                <p>Il n'y a aucune réservation pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Véhicule</th>
                            <th>Dates</th>
                            <th>Prix Total</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $reservation): ?>
                            <tr>
                                <td class="cell-id">#<?= $reservation['id'] ?></td>
                                <td class="cell-client">
                                    <div class="client-info">
                                        <strong><?= htmlspecialchars($reservation['prenom'] . ' ' . $reservation['nom']) ?></strong>
                                        <small><?= htmlspecialchars($reservation['email'] ?? 'N/A') ?></small>
                                    </div>
                                </td>
                                <td class="cell-vehicle">
                                    <span class="vehicle-name"><?= htmlspecialchars($reservation['modele']) ?></span>
                                </td>
                                <td class="cell-dates">
                                    <div class="date-range">
                                        <span class="date-start"><?= date('d/m/Y', strtotime($reservation['date_debut'])) ?></span>
                                        <span class="date-separator">→</span>
                                        <span class="date-end"><?= date('d/m/Y', strtotime($reservation['date_fin'])) ?></span>
                                    </div>
                                </td>
                                <td class="cell-price">
                                    <span class="price-badge">
                                        <?= isset($reservation['prix_total']) ? number_format($reservation['prix_total'], 2, ',', ' ') . ' Da' : 'N/A' ?>
                                    </span>
                                </td>
                                <td class="cell-status">
                                    <span class="status-badge status-<?= strtolower(str_replace('_', '-', $reservation['statut'])) ?>">
                                        <?php
                                            $statuts = [
                                                'en_attente' => '⏳ En attente',
                                                'confirmee' => '✓ Confirmée',
                                                'annulee' => '✕ Annulée',
                                                'completed' => '✓ Complétée'
                                            ];
                                            echo $statuts[$reservation['statut']] ?? htmlspecialchars($reservation['statut']);
                                        ?>
                                    </span>
                                </td>
                                <td class="cell-actions">
                                    <div class="action-buttons">
                                        <a href="<?= SITE_URL ?>views/admin/reservations/show.php?id=<?= $reservation['id'] ?>" 
                                           class="btn-action btn-view" title="Voir les détails">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if ($reservation['statut'] === 'en_attente'): ?>
                                            <a href="<?= SITE_URL ?>actions/reservations/confirmer.php?id=<?= $reservation['id'] ?>" 
                                               class="btn-action btn-approve" title="Confirmer">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($reservation['statut'] !== 'annulee'): ?>
                                            <a href="<?= SITE_URL ?>actions/reservations/annuler.php?id=<?= $reservation['id'] ?>" 
                                               class="btn-action btn-delete" title="Annuler"
                                               onclick="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.admin-content {
    padding: 40px 20px;
    background-color: var(--bg-light);
    min-height: calc(100vh - var(--header-height));
}

.page-header {
    margin-bottom: 32px;
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.header-top h1 {
    font-size: 2rem;
    color: var(--text-black);
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-top p {
    color: var(--text-medium);
    font-size: 0.95rem;
}

.header-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
}

.stat-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    border-left: 4px solid var(--primary);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.stat-box.pending {
    border-left-color: #FF9800;
}

.stat-box.confirmed {
    border-left-color: #4CAF50;
}

.stat-box.cancelled {
    border-left-color: #EF4444;
}

.stat-number {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--text-black);
}

.stat-label {
    font-size: 0.85rem;
    color: var(--text-medium);
    font-weight: 500;
}

.content-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state i {
    font-size: 3rem;
    color: var(--text-light);
    margin-bottom: 16px;
}

.empty-state h3 {
    font-size: 1.3rem;
    color: var(--text-dark);
    margin-bottom: 8px;
}

.empty-state p {
    color: var(--text-medium);
}

.table-wrapper {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.95rem;
}

.data-table thead {
    background-color: var(--bg-soft);
    border-bottom: 2px solid #E0E0E0;
}

.data-table thead th {
    padding: 16px;
    text-align: left;
    font-weight: 600;
    color: var(--text-dark);
    white-space: nowrap;
}

.data-table tbody tr {
    border-bottom: 1px solid #F0F0F0;
    transition: background-color 0.2s ease;
}

.data-table tbody tr:hover {
    background-color: #F8FBFF;
}

.data-table tbody td {
    padding: 14px 16px;
    color: var(--text-dark);
}

.cell-id {
    font-weight: 600;
    color: var(--primary);
}

.client-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.client-info strong {
    color: var(--text-black);
}

.client-info small {
    color: var(--text-medium);
    font-size: 0.85rem;
}

.vehicle-name {
    font-weight: 500;
    color: var(--text-dark);
}

.date-range {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.date-separator {
    color: var(--text-light);
}

.price-badge {
    background-color: var(--primary-soft);
    color: var(--primary);
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
}

.status-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    white-space: nowrap;
}

.status-en-attente {
    background-color: #FFF3E0;
    color: #F57C00;
}

.status-confirmee {
    background-color: #E8F5E9;
    color: #2E7D32;
}

.status-annulee {
    background-color: #FFEBEE;
    color: #C62828;
}

.status-completed {
    background-color: #E1F5FE;
    color: #0277BD;
}

.cell-actions {
    display: flex;
    justify-content: center;
}

.action-buttons {
    display: flex;
    gap: 8px;
}

.btn-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.2s ease;
    text-decoration: none;
}

.btn-view {
    background-color: #E3F2FD;
    color: #1976D2;
}

.btn-view:hover {
    background-color: #1976D2;
    color: white;
    transform: scale(1.1);
}

.btn-approve {
    background-color: #E8F5E9;
    color: #2E7D32;
}

.btn-approve:hover {
    background-color: #2E7D32;
    color: white;
    transform: scale(1.1);
}

.btn-delete {
    background-color: #FFEBEE;
    color: #C62828;
}

.btn-delete:hover {
    background-color: #C62828;
    color: white;
    transform: scale(1.1);
}

@media (max-width: 1024px) {
    .header-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .admin-content {
        padding: 20px 12px;
    }

    .header-top {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .header-top h1 {
        font-size: 1.5rem;
    }

    .header-stats {
        grid-template-columns: 1fr;
    }

    .data-table {
        font-size: 0.85rem;
    }

    .data-table thead th,
    .data-table tbody td {
        padding: 10px 8px;
    }

    .action-buttons {
        gap: 4px;
    }

    .btn-action {
        width: 32px;
        height: 32px;
        font-size: 0.8rem;
    }
}

@media (max-width: 640px) {
    .header-top h1 {
        font-size: 1.3rem;
    }

    .data-table {
        font-size: 0.75rem;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .cell-client small {
        display: none;
    }

    .date-separator {
        display: none;
    }

    .date-range {
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
    }
}
</style>

<?php include dirname(__DIR__, 2) . '/layouts/footer.php'; ?>