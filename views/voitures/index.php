<?php
$page_title = "Accueil - Location de voitures";
$show_navbar = true;
require_once '../../config/config.php';
require_once '../../config/Database.php';
require_once '../../models/Voiture.php';
require_once '../../models/Category.php';
require_once '../../models/Marque.php';
include '../../includes/header.php';

$voitureModel = new Voiture();
$categoryModel = new Category();
$marqueModel = new Marque();

$categories = $categoryModel->getCategories();
$marques = $marqueModel->getAllMarques();

$search = trim($_GET['search'] ?? '');
$marqueFilter = (int)($_GET['marque'] ?? 0);
$typeFilter = (int)($_GET['type'] ?? 0);
$transmissionFilter = trim($_GET['transmission'] ?? '');
$carburantFilter = trim($_GET['carburant'] ?? '');
$sort = $_GET['sort'] ?? 'priceAsc';

$voituresActives = $voitureModel->getVoituresActives();

$availableTransmissions = array_values(array_unique(array_filter(array_map('trim', array_column($voituresActives, 'transmission')))));
sort($availableTransmissions);
$availableCarburants = array_values(array_unique(array_filter(array_map('trim', array_column($voituresActives, 'carburant')))));
sort($availableCarburants);

if ($marqueFilter > 0) {
    $voituresActives = array_filter($voituresActives, function ($v) use ($marqueFilter) {
        return (int)($v['marque_id'] ?? 0) === $marqueFilter;
    });
}

if ($typeFilter > 0) {
    $voituresActives = array_filter($voituresActives, function ($v) use ($typeFilter) {
        return (int)($v['categorie_id'] ?? 0) === $typeFilter;
    });
}

if (!empty($transmissionFilter)) {
    $voituresActives = array_filter($voituresActives, function ($v) use ($transmissionFilter) {
        return strcasecmp(trim($v['transmission'] ?? ''), $transmissionFilter) === 0;
    });
}

if (!empty($carburantFilter)) {
    $voituresActives = array_filter($voituresActives, function ($v) use ($carburantFilter) {
        return strcasecmp(trim($v['carburant'] ?? ''), $carburantFilter) === 0;
    });
}

if (!empty($search)) {
    $voituresActives = array_filter($voituresActives, function ($v) use ($search) {
        return stripos($v['modele'] ?? '', $search) !== false
            || stripos($v['nom'] ?? '', $search) !== false
            || stripos($v['description'] ?? '', $search) !== false;
    });
}

if ($sort === 'priceDesc') {
    usort($voituresActives, function ($a, $b) {
        return floatval($b['prix_jour'] ?? 0) <=> floatval($a['prix_jour'] ?? 0);
    });
} else {
    usort($voituresActives, function ($a, $b) {
        return floatval($a['prix_jour'] ?? 0) <=> floatval($b['prix_jour'] ?? 0);
    });
}

$perPage = 6;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = count($voituresActives);
$totalPages = (int)ceil($total / $perPage);
$offset = ($page - 1) * $perPage;
$pagedVoitures = array_slice($voituresActives, $offset, $perPage);

function preserveQuery(array $overrides = []) {
    $query = array_merge($_GET, $overrides);
    return http_build_query($query);
}
?>
<main>
    <section class="vehicules-page">
        <div class="page-header">
            <h1>Nos véhicules</h1>
        </div>

        <div class="page-layout">
            <aside class="filters-panel">
                <h2>Filtres</h2>
                <form method="GET" action="vehicules.php" class="filters-form">
                    <div class="filter-group">
                        <label for="marque">Marque de véhicule</label>
                        <select id="marque" name="marque">
                            <option value="">Sélectionner une marque...</option>
                            <?php foreach ($marques as $marque): ?>
                                <option value="<?= (int)$marque['id_marque'] ?>" <?= $marqueFilter === (int)$marque['id_marque'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($marque['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="type">Type de véhicule</label>
                        <select id="type" name="type">
                            <option value="">Sélectionner un type...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id_category'] ?>" <?= $typeFilter === (int)$cat['id_category'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="transmission">Transmission</label>
                        <select id="transmission" name="transmission">
                            <option value="">Sélectionner...</option>
                            <?php foreach ($availableTransmissions as $transmission): ?>
                                <option value="<?= htmlspecialchars($transmission) ?>" <?= strcasecmp($transmissionFilter, $transmission) === 0 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($transmission) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="carburant">Carburant</label>
                        <select id="carburant" name="carburant">
                            <option value="">Sélectionner...</option>
                            <?php foreach ($availableCarburants as $carburant): ?>
                                <option value="<?= htmlspecialchars($carburant) ?>" <?= strcasecmp($carburantFilter, $carburant) === 0 ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($carburant) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                   

                    <div class="filter-actions">
    <button type="submit" class="btn btn-primary">
        Filtres
    </button>

    <a href="vehicules.php" class="btn btn-icon">
        <i class="fas fa-rotate-left"></i>
    </a>
</div>
                </form>
            </aside>

            <section class="cars-list">
                <div class="list-header">
                  
                    <form method="GET" class="sort-form">
                        <?php foreach (['marque','type','transmission','carburant','search','page'] as $field): ?>
                            <?php if (isset($_GET[$field]) && $_GET[$field] !== '' && $field !== 'page'): ?>
                                <input type="hidden" name="<?= htmlspecialchars($field) ?>" value="<?= htmlspecialchars($_GET[$field]) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <label for="sort">Trier par</label>
                        <select id="sort" name="sort" onchange="this.form.submit()">
                            <option value="priceAsc" <?= $sort === 'priceAsc' ? 'selected' : '' ?>>Prix ascendant</option>
                            <option value="priceDesc" <?= $sort === 'priceDesc' ? 'selected' : '' ?>>Prix descendant</option>
                        </select>
                    </form>
                </div>

                <?php if (empty($pagedVoitures)): ?>
                    <div class="no-results">
                        <p>Aucun véhicule ne correspond aux filtres sélectionnés.</p>
                    </div>
                <?php else: ?>
                    <div class="cars-grid">
                        <?php foreach ($pagedVoitures as $voiture): ?>
                            <?php
                                $imageSrc = $voiture['image_principale'] ?? 'assets/images/no-car-placeholder.svg';
                                if (strpos($imageSrc, 'http') !== 0 && strpos($imageSrc, '/') !== 0) {
                                    $imageSrc = 'assets/' . ltrim($imageSrc, '/\\');
                                }
                                $prixDa = number_format(floatval($voiture['prix_jour'] ?? 0), 2, ',', ' ');
                            ?>
                            <article class="car-card">
                                <div class="car-image">
                                    <img src="<?= SITE_URL . ltrim($imageSrc, '/\\') ?>" alt="<?= htmlspecialchars($voiture['modele'] ?? 'Véhicule') ?>">
                                </div>
                                <div class="car-body">
                                    <div class="car-summary">
                                        <h3><?= htmlspecialchars($voiture['modele'] ?? 'Modèle inconnu') ?></h3>
                                        <p class="brand"><?= htmlspecialchars($voiture['nom'] ?? 'Marque inconnue') ?></p>
                                    </div>

                                    <div class="car-specs">
                                        <span><strong>Transmission</strong><?= htmlspecialchars($voiture['transmission'] ?? 'N/A') ?></span>
                                        <span><strong>Places</strong><?= htmlspecialchars($voiture['places'] ?? 'N/A') ?></span>
                                        <span><strong>Carburant</strong><?= htmlspecialchars($voiture['carburant'] ?? 'N/A') ?></span>
                                    </div>

                                    <div class="car-footer">
                                        <div class="car-price">
                                            <strong><?= $prixDa ?> Da</strong>
                                            <span>/jour</span>
                                        </div>
                                        <a class="btn btn-details" href="<?= SITE_URL ?>views/voitures/show.php?id=<?= (int)$voiture['id'] ?>">Plus de détails</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="vehicules.php?<?= preserveQuery(['page' => $i]) ?>" class="page-item <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            </section>
        </div>
    </section>
</main>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
