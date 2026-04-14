<?php
session_start();
require_once dirname(__DIR__, 2) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__, 2) . '/models/Statistique.php';

$statistique = new Statistique();
$nb_utilisateurs = count($statistique->Statistique_utilisateur());
$nb_vehicules = count($statistique->Statistique_vehicule());
$nb_reservations = count($statistique->Statistique_reservation());
$nb_reservations_confirmees = count($statistique->Statistique_reservation_Confirmee());
$nb_reservations_annulees = count($statistique->Statistique_reservation_annuler());
$nb_avis = count($statistique->Statistique_avis());

$page_title = "Tableau de bord";

// DÃ©marrer la bufferisation
ob_start();
?>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_utilisateurs, 0, ',', ' ') ?></h3>
            <p>Utilisateurs inscrits</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-car"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_vehicules, 0, ',', ' ') ?></h3>
            <p>VÃ©hicules disponibles</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_reservations_confirmees, 0, ',', ' ') ?></h3>
            <p>RÃ©servations confirmÃ©es</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_reservations_annulees, 0, ',', ' ') ?></h3>
            <p>RÃ©servations annulÃ©es</p>
        </div>
    </div>

   

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_reservations, 0, ',', ' ') ?></h3>
            <p>Total rÃ©servations</p>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <h2>
        <i class="fas fa-bolt"></i>
        Actions rapides
    </h2>
    <div class="actions-grid">
        <a href="voitures/index.php?action=ajouter" class="action-card">
            <i class="fas fa-plus-circle"></i>
            <span>Ajouter un vÃ©hicule</span>
        </a>
        <a href="categories/index.php?action=ajouter" class="action-card">
            <i class="fas fa-plus-circle"></i>
            <span>Nouvelle catÃ©gorie</span>
        </a>
        <a href="marques/index.php?action=ajouter" class="action-card">
            <i class="fas fa-plus-circle"></i>
            <span>Nouvelle marque</span>
        </a>
        <a href="reservations/index.php" class="action-card">
            <i class="fas fa-eye"></i>
            <span>Voir rÃ©servations</span>
        </a>
        <a href="statistiques/index.php" class="action-card">
            <i class="fas fa-chart-bar"></i>
            <span>Statistiques</span>
        </a>
        
    </div>
</div>

<!-- Section activitÃ© rÃ©cente -->
<div class="recent-activity">
    <h2 style="font-size: var(--font-size-xl); color: var(--text-dark); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-clock" style="color: var(--primary);"></i>
        ActivitÃ© rÃ©cente
    </h2>
    <p style="color: var(--text-medium); text-align: center; padding: 20px;">
        <i class="fas fa-chart-line" style="font-size: 48px; color: var(--primary-light); opacity: 0.5; margin-bottom: 10px;"></i>
        <br>
        Les statistiques dÃ©taillÃ©es seront bientÃ´t disponibles
    </p>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/admin_header.php';
?>


