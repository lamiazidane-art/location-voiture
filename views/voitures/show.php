<?php
$page_title = "Détails véhicule";
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Voiture.php';
include __DIR__ . '/../layouts/header.php';

$id = (int)($_GET['id'] ?? 0);
$voitureModel = new Voiture();
$voiture = $id ? $voitureModel->getVoitureById($id) : null;

if (!$voiture) {
    header("Location: " . SITE_URL . "views/voitures/index.php");
    exit;
}

$images = $voiture['images'] ?? [];
$mainImage = $images[0]['image_path'] ?? 'assets/images/no-car-placeholder.svg';
if (strpos($mainImage, 'assets/') !== 0) {
    $mainImage = 'assets/' . ltrim($mainImage, '/');
}
$prixDa = (float)($voiture['prix_jour'] ?? 0);
$prixEur = $prixDa / 230;
?>

<section class="vehicle-detail">
    <div class="section-content">
        <div class="breadcrumb">
            <a href="<?= SITE_URL ?>index.php">Accueil</a>
            <span>/</span>
            <a href="<?= SITE_URL ?>views/voitures/index.php">Voitures</a>
            <span>/</span>
            <span><?= htmlspecialchars($voiture['modele']) ?></span>
        </div>

        <div class="detail-grid">
            <div class="detail-gallery">
                <div class="main-image">
                    <img id="mainCarImage" src="<?= SITE_URL . $mainImage ?>" alt="<?= htmlspecialchars($voiture['modele']) ?>">
                </div>
                <?php if (!empty($images)): ?>
                    <div class="thumbs">
                        <?php foreach ($images as $img): ?>
                            <?php
                                $src = $img['image_path'];
                                if (strpos($src, 'assets/') !== 0) {
                                    $src = 'assets/' . ltrim($src, '/');
                                }
                            ?>
                                <button type="button" class="thumb-button" onclick="swapImage('<?= SITE_URL . $src ?>')">
                                    <img src="<?= SITE_URL . $src ?>" alt="<?= htmlspecialchars($voiture['modele']) ?>">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="detail-info">
                    <div class="detail-header">
                        <h1><?= htmlspecialchars($voiture['modele']) ?></h1>
                        <p class="detail-brand"><?= htmlspecialchars($voiture['marque'] ?? '') ?></p>
                    </div>

                    <?php if (!empty($voiture['description'])): ?>
                        <p class="detail-description"><?= nl2br(htmlspecialchars($voiture['description'])) ?></p>
                    <?php endif; ?>

                    <div class="detail-specs">
                        <div><strong>Transmission</strong><span><?= htmlspecialchars($voiture['transmission'] ?? 'N/A') ?></span></div>
                        <div><strong>Type de carburant</strong><span><?= htmlspecialchars($voiture['carburant'] ?? 'N/A') ?></span></div>
                        <div><strong>Places</strong><span><?= htmlspecialchars($voiture['places'] ?? 'N/A') ?></span></div>
                        <div><strong>Prix par jour (â¬)</strong><span><?= number_format($prixEur, 2, ',', ' ') ?> â¬</span></div>
                        <div><strong>Prix par jour (DA)</strong><span><?= number_format($prixDa, 2, ',', ' ') ?> Da</span></div>
                        <div><strong>Limite journaliÃ¨re</strong><span><?= htmlspecialchars($voiture['limite_journaliere'] ?? '300 km') ?></span></div>
                    </div>

                    <div class="detail-conditions">
                        <div class="conditions-block">
                            <h3>Conditions</h3>
                            <ul>
                                <li>Non-fumeur</li>
                                <li>Pas d'animaux</li>
                                <li>Pas de hors-piste</li>
                                <li>Pas d'excÃ¨s de vitesse</li>
                            </ul>
                        </div>
                        <div class="conditions-block">
                            <h3>Exigences</h3>
                            <ul>
                                <li>Permis 2+</li>
                                <li>Caution (Garantie)</li>
                                <li>Retourner propre</li>
                                <li>Politique de carburant</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="booking-form">
            <h2>Réserver maintenant</h2>
            
            <?php if (!empty($_SESSION['booking_errors'])): ?>
                <div class="booking-errors">
                    <?php foreach ($_SESSION['booking_errors'] as $error): ?>
                        <div class="error-message">❌ <?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
                <?php unset($_SESSION['booking_errors']); ?>
            <?php endif; ?>
            
            <form method="POST" action="<?= SITE_URL ?>actions/reservations/guest-booking.php">
                <input type="hidden" name="voiture_id" value="<?= (int)$voiture['id'] ?>">

                <div class="form-row">
                    <input type="text" name="prenom" placeholder="Prénom" required>
                    <input type="text" name="nom" placeholder="Nom de famille" required>
                </div>
                <div class="form-row">
                    <input type="email" name="email" placeholder="Adresse e-mail" required>
                    <input type="tel" name="telephone" placeholder="Numéro de téléphone" required>
                </div>
                <div class="form-row">
                    <select name="but_location" required>
                        <option value="">Sélectionnez un but</option>
                        <option value="loisir">Loisir</option>
                        <option value="professionnel">Professionnel</option>
                        <option value="evenement">Événement</option>
                    </select>
                </div>
                <div class="form-row">
                    <input type="date" name="date_debut" required>
                    <input type="date" name="date_fin" required>
                </div>
                <div class="form-row">
                    <input type="text" name="lieuPriseEnCharge" placeholder="Lieu de prise en charge" required>
                    <input type="text" name="lieuRetour" placeholder="Lieu de retour" required>
                </div>
                <button type="submit" class="btn-reserve">Procéder à la réservation</button>
            </form>
        </div>
    </div>
</section>

<script>
function swapImage(src) {
    const main = document.getElementById('mainCarImage');
    if (main) main.src = src;
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>

