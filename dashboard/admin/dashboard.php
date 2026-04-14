<?php
session_start();
require_once dirname(__DIR__, 2) . '/middleware/Check_user_connexion.php';
require_once dirname(__DIR__, 2) . '/Models/statistique.php';

$statistique = new Statistique();
$nb_utilisateurs = count($statistique->Statistique_utilisateur());
$nb_vehicules = count($statistique->Statistique_vehicule());
$nb_reservations = count($statistique->Statistique_reservation());
$nb_reservations_confirmees = count($statistique->Statistique_reservation_Confirmee());
$nb_reservations_annulees = count($statistique->Statistique_reservation_annuler());
$nb_avis = count($statistique->Statistique_avis());

$page_title = "Tableau de bord";

// Démarrer la bufferisation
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
            <p>Véhicules disponibles</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_reservations_confirmees, 0, ',', ' ') ?></h3>
            <p>Réservations confirmées</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-times-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_reservations_annulees, 0, ',', ' ') ?></h3>
            <p>Réservations annulées</p>
        </div>
    </div>

   

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-calendar-alt"></i>
        </div>
        <div class="stat-details">
            <h3><?= number_format($nb_reservations, 0, ',', ' ') ?></h3>
            <p>Total réservations</p>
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
        <a href="voiture.php?action=add" class="action-card">
            <i class="fas fa-plus-circle"></i>
            <span>Ajouter un véhicule</span>
        </a>
        <a href="categories.php?action=add" class="action-card">
            <i class="fas fa-plus-circle"></i>
            <span>Nouvelle catégorie</span>
        </a>
        <a href="reservation.php" class="action-card">
            <i class="fas fa-eye"></i>
            <span>Voir réservations</span>
        </a>
        <a href="statistique.php" class="action-card">
            <i class="fas fa-chart-bar"></i>
            <span>Statistiques</span>
        </a>
        
    </div>
</div>

<!-- Section activité récente -->
<div class="recent-activity">
    <h2 style="font-size: var(--font-size-xl); color: var(--text-dark); margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-clock" style="color: var(--primary);"></i>
        Activité récente
    </h2>
    <p style="color: var(--text-medium); text-align: center; padding: 20px;">
        <i class="fas fa-chart-line" style="font-size: 48px; color: var(--primary-light); opacity: 0.5; margin-bottom: 10px;"></i>
        <br>
        Les statistiques détaillées seront bientôt disponibles
    </p>
</div>

<?php
$content = ob_get_clean();
include 'admin_layout.php';
?>