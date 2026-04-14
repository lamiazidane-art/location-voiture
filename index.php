<?php
$page_title = "Accueil - Location de voitures";
$show_navbar = true;
require_once 'config/config.php';
require_once 'config/Database.php';
require_once 'models/User.php';
require_once 'models/Voiture.php';
require_once 'models/Category.php';
require_once 'models/marque.php';
include 'includes/header.php';

$userObj = new User;
$admin = $userObj->getAdmin();
if(!$admin){
    echo "Aucun administrateur trouvé";
    exit;
}

$search = $_GET['search'] ?? '';

$voitureModel = new Voiture();


$voituresActives = $voitureModel->getVoituresActives();
$marqueModel = new Marque();
$marques = $marqueModel->getAllMarques();


// Vérifions chaque voiture individuellement
$allVoitures = $voitureModel->getAllVoitures();
foreach ($allVoitures as $v) {
    $marque = $v['nom'] ?? $v['marque'] ?? 'N/A';
    $modele = $v['modele'] ?? 'N/A';
    $status = $v['status'] ?? 'N/A';
    $disponible = $v['disponible'] ?? 'N/A';
    echo "<!-- Voiture ID {$v['id']}: {$marque} {$modele} - Status: {$status}, Disponible: {$disponible} -->";
}

// Filtrer par recherche si nécessaire
if (!empty($search)) {
    $voituresActives = array_filter($voituresActives, function($v) use ($search) {
        return stripos($v['modele'], $search) !== false;
    });
}

// Récupérer les catégories pour le filtre
$categoryModel = new Category();
$categories = $categoryModel->getCategories();

function getAccueilVehicleImageSrc(array $voiture): string {
    $img_src = SITE_URL . 'assets/images/no-car-placeholder.svg';

    if (!empty($voiture['image_principale'])) {
        $temp_path = ltrim($voiture['image_principale'], '/');
        $url_path = SITE_URL . $temp_path;
        $candidate_paths = [];
        $candidate_paths[] = __DIR__ . '/' . $temp_path;
        $candidate_paths[] = $_SERVER['DOCUMENT_ROOT'] . '/location/' . $temp_path;

        if (strpos($temp_path, 'uploads/') === 0) {
            $candidate_paths[] = __DIR__ . '/assets/' . $temp_path;
            if (empty($url_path) || strpos($url_path, 'uploads/') !== false) {
                $url_path = SITE_URL . 'assets/' . substr($temp_path, strlen('uploads/'));
            }
        }

        if (strpos($temp_path, 'assets/') !== 0) {
            $candidate_paths[] = __DIR__ . '/' . 'assets/' . $temp_path;
        }

        if (strpos($temp_path, 'location/') === 0) {
            $url_path = SITE_URL . substr($temp_path, strlen('location/'));
            $candidate_paths[] = __DIR__ . '/' . substr($temp_path, strlen('location/'));
        }

        foreach ($candidate_paths as $candidate) {
            if (file_exists($candidate)) {
                $img_src = $url_path;
                break;
            }
        }
    }

    return $img_src;
}

function groupVoituresParMarque(array $voitures, array $marques): array {
    $groupes = [];

    foreach ($voitures as $voiture) {
        $marqueNom = trim((string)($voiture['nom'] ?? $voiture['marque'] ?? ''));

        if ($marqueNom === '') {
            continue;
        }

        $marqueId = (int)($voiture['marque_id'] ?? 0);
        $groupKey = $marqueId > 0 ? 'id:' . $marqueId : 'name:' . strtolower($marqueNom);

        if (!isset($groupes[$groupKey])) {
            $groupes[$groupKey] = [
                'id_marque' => $marqueId,
                'nom' => $marqueNom,
                'voitures' => [],
            ];
        }

        $groupes[$groupKey]['voitures'][] = $voiture;
    }

    $ordered = [];

    foreach ($marques as $marque) {
        $marqueId = (int)($marque['id_marque'] ?? 0);
        $groupKey = 'id:' . $marqueId;

        if (isset($groupes[$groupKey])) {
            $groupes[$groupKey]['id_marque'] = $marqueId;
            $groupes[$groupKey]['nom'] = $marque['nom'] ?? $groupes[$groupKey]['nom'];
            $ordered[] = $groupes[$groupKey];
            unset($groupes[$groupKey]);
        }
    }

    foreach ($groupes as $group) {
        $ordered[] = $group;
    }

    return $ordered;
}

function renderAccueilVoitureCard(array $voiture): void {
    $img_src = getAccueilVehicleImageSrc($voiture);
    $titre = trim(($voiture['nom'] ?? $voiture['marque'] ?? 'Voiture') . ' ' . ($voiture['modele'] ?? 'N/A'));
    $prixJour = number_format((float)($voiture['prix_jour'] ?? 0), 0, ',', ' ');
    $kilometrage = number_format((float)($voiture['kilometrage'] ?? 0), 0, ',', ' ');
    $voitureId = (int)($voiture['id'] ?? 0);
    ?>
    <div class="vehicule-card">
        <div class="vehicule-image">
            <img src="<?= htmlspecialchars($img_src) ?>"
                 alt="<?= htmlspecialchars($titre) ?>"
                 onerror="this.src='assets/images/no-car-placeholder.svg'">
            <?php if (($voiture['disponible'] ?? 1) == 1): ?>
                <span class="disponible-badge">Disponible</span>
            <?php endif; ?>
        </div>

        <div class="vehicule-details">
            <h3 class="vehicule-title">
                <?= htmlspecialchars($titre) ?>
            </h3>

            <div class="vehicule-specs">
                <div class="spec-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span><?= $kilometrage ?> km</span>
                </div>
                <div class="spec-item">
                    <i class="fas fa-cogs"></i>
                    <span><?= htmlspecialchars($voiture['transmission'] ?? 'N/A') ?></span>
                </div>
            </div>

            <div class="vehicule-footer">
                <div class="vehicule-price">
                    <span class="price"><?= $prixJour ?> Da</span>
                    <span class="per-day">/jour</span>
                </div>
                <a href="reservation.php?id=<?= $voitureId ?>" class="btn-reserver">
                    Réserver maintenant <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
    <?php
}

$voituresParMarque = groupVoituresParMarque($voituresActives, $marques);
?>

<main>
    <!-- Hero Section -->
    <section class="hero-section">
       
        <div class="section-content">
            <div class="hero-details">
                <h2 class="title">Location de Voitures</h2>
                <h3 class="subtitle">Découvrez nos véhicules aux meilleurs prix en Algérie !</h3>
                <p class="description">
                    Louez la voiture de vos rêves pour vos déplacements professionnels ou vos voyages. 
                    Large choix de véhicules récents et bien entretenus.
                </p>

                <div class="buttons">
                    <a href="#vehicules" class="button order-now">Voir nos véhicules</a>
                    <a href="<?= SITE_URL ?>views/pages/contact.php" class="button contact-us">Nous contacter</a>
                </div>
            </div>

            <div class="hero-image-wrapper">
                <img src="assets/images/v.png" alt="Voiture de location" class="hero-image">
            </div>
        </div>
       
    </section>
    <section class="header-form">
        <form action="/">
            
        <div class="input-group">
            <label for="location">Pick up & Return location</label>
            <input type="text" id="location" name="location" placeholder="Dallas,Texas"/>
            </div>
            <div class="input-group">
            <label for="start">Pick up & Return location</label>
            <input type="text" id="start" name="start" placeholder="avril 14,8:00AM"/>
            </div>
            <div class="input-group">
            <label for="stop">Pick up & Return location</label>
            <input type="text" id="stop" name="stop" placeholder="avril 14,5:00PM"/>
            </div>
            <button class="btn">Search <i class="ri-search-line"></i></button>

        </form>
    </section>

    <!-- About Section -->
   
    <section class="section-container about-container" >
        <h2 class="section-header">Comment ça marche</h2>
        <p class="section-description">
            Découvrez comment louer une voiture facilement en quelques étapes simples.
                Choisissez votre emplacement, sélectionnez la date de prise en charge
                et réservez la voiture qui correspond à vos besoins
        </p>
        <div class="about-grid">
            <div class="about-card">
                <span><i class="fa-solid fa-location-dot icon"></i></span>
                <h4>Vérifiez la voiture</h4>
                <p>Choisissez votre emplacement et sélectionnez le véhicule qui correspond à vos besoins.</p>
            </div>
            <div class="about-card active">
                <span><i class="fa-solid fa-calendar icon"></i></span>
                <h4>Sélectionner la date</h4>
                <p>Choisissez vos dates de prise en charge et de retour selon votre planning.</p>
        </div>
            <div class="about-card">
                <span><i class="fa-solid fa-car icon"></i></span>
                <h4>Réserver la voiture</h4>
                <p>Confirmez votre réservation et profitez de votre véhicule en toute sérénité.</p>
            </div>
    </section> 
    <!-- Section Marques -->
    <section class="about-marque">
        <div class="about-details">
            <div class="header-marque">
            <h2 class="titles">Nos Marques</h2>
            
            <p class="explorer">Explorer tous ></p>
            </div>
            <p class="sous-title">Marques</p>
        </div>
        
     <div class="marques-wrapper">
     <button class="scroll-btn left">
        <i class="fa-solid fa-angle-left"></i>
     </button>

     <div class="marques-grid">
        <?php foreach ($marques as $marque): ?>
            <?php
                // Normalize brand logo path
                $logo_src = 'assets/images/no-car-placeholder.svg'; // Default fallback
                
                if (!empty($marque['logo'])) {
                    $logo_path = $marque['logo'];
                    
                    // Remove leading slashes
                    $logo_path = ltrim($logo_path, '/');
                    
                    // Check if path already has correct prefix
                    if (strpos($logo_path, 'assets/') === 0 || strpos($logo_path, 'uploads/') === 0) {
                        // Path already has correct prefix
                        $final_logo = $logo_path;
                    } else {
                        // Try assets/uploads first
                        $final_logo = 'assets/uploads/' . $logo_path;
                    }
                    
                    // Verify file exists, otherwise try alternative path
                    if (file_exists($final_logo)) {
                        $logo_src = $final_logo;
                    } elseif (file_exists('uploads/' . ltrim($logo_path, '/'))) {
                        $logo_src = 'uploads/' . ltrim($logo_path, '/');
                    }
                }
            ?>
            <div class="marque-card">
                <img src="<?= htmlspecialchars($logo_src) ?>" alt="<?= htmlspecialchars($marque['nom']) ?>"
                     onerror="this.src='assets/images/no-car-placeholder.svg'">
                <h3><?= htmlspecialchars($marque['nom']) ?></h3>
            </div>
        <?php endforeach; ?>
     </div>

     <button class="scroll-btn right">
        <i class="fa-solid fa-angle-right"></i>
     </button>
     </div>
        
    </section>
    <!-- Section Véhicules -->
<!-- Section Véhicules avec carrousel horizontal -->
<section id="vehicules" class="vehicules-section">
    <div class="section-content-vehicles">
        <h2 class="title">Nos Véhicules</h2>
        <p class="sous-title">Découvrir nos véhicules</p>

        <!-- Conteneur du carrousel -->
        <div class="vehicules-carousel-container">
            <button class="carousel-nav prev" id="prevVehicule">
                <i class="fas fa-chevron-left"></i>
            </button>
            
            <div class="vehicules-carousel" id="vehiculesCarousel">
                <?php if (empty($voituresActives)): ?>
                    <div class="no-vehicules">
                        <i class="fas fa-car"></i>
                        <h3>Aucun véhicule disponible pour le moment</h3>
                        <p>Revenez plus tard, nous ajoutons régulièrement de nouveaux véhicules.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($voituresActives as $voiture): ?>
                        <?php renderAccueilVoitureCard($voiture); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <button class="carousel-nav next" id="nextVehicule">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        
        <!-- Indicateurs de pagination -->
        <div class="carousel-dots" id="carouselDots"></div>
    </div>
</section>

<?php if (!empty($voituresParMarque)): ?>
<section class="vehicules-section marque-vehicles-section">
    <div class="section-content-vehicles">
        <h2 class="title">Voitures par marque</h2>
        <p class="sous-title">Découvrez les véhicules disponibles par constructeur</p>

        <?php foreach ($voituresParMarque as $groupeMarque): ?>
            <?php if (empty($groupeMarque['voitures'])) continue; ?>
            <div class="marque-vehicules-block">
                <div class="marque-vehicules-header">
                    <div>
                        <h3 class="marque-vehicules-title">Voitures de la marque</h3>
                        <p class="marque-vehicules-name"><?= htmlspecialchars($groupeMarque['nom']) ?></p>
                    </div>
                    <a class="marque-vehicules-link" href="<?= SITE_URL ?>views/voitures/index.php?marque=<?= (int)($groupeMarque['id_marque'] ?? 0) ?>">
                        Explorer tout >
                    </a>
                </div>

                <div class="vehicules-carousel marque-vehicules-carousel">
                    <?php foreach ($groupeMarque['voitures'] as $voiture): ?>
                        <?php renderAccueilVoitureCard($voiture); ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="contact">
    <div class="formulaire">
        <h1>Contactez-nous</h1>
        <form method="post" action="traitement.php">
            <label for="name">
                <i class="fas fa-user"></i> Votre nom
            </label>
            <input type="text" id="name" name="name" placeholder="Votre nom complet" required>
            
            <label for="email">
                <i class="fas fa-envelope"></i> Email
            </label>
            <input type="email" id="email" name="email" placeholder="Votre email" required>
            
            <label for="message">
                <i class="fas fa-comment"></i> Message
            </label>
            <textarea id="message" name="message" placeholder="Écrivez votre message ici..." required></textarea>
            
            <input type="submit" value="Envoyer le message">
        </form>    
    </div>
    
    <div class="informations">
        <h2><i class="fas fa-address-card"></i> Nos coordonnées</h2>
        
        <p>
            <i class="fas fa-envelope"></i>
            <a href="mailto:<?php echo $admin['email']; ?>"><?php echo $admin['email']; ?></a>
        </p>
        
        <p>
            <i class="fas fa-phone"></i>
            <a href="tel:<?php echo $admin['telephone']; ?>"><?php echo $admin['telephone']; ?></a>
        </p>
        
        <p>
            <i class="fas fa-map-marker-alt"></i>
            <span><?php echo $admin['adresse']; ?></span>
        </p>
        
        <div class="social-links">
            <a href="https://www.facebook.com/tonprofil" target="_blank" title="Facebook">
                <i class="fab fa-facebook-f"></i>
            </a>
            <a href="#" target="_blank" title="Instagram">
                <i class="fab fa-instagram"></i>
            </a>
            <a href="#" target="_blank" title="Twitter">
                <i class="fab fa-twitter"></i>
            </a>
            <a href="#" target="_blank" title="LinkedIn">
                <i class="fab fa-linkedin-in"></i>
            </a>
        </div>
    </div>  
</section>
<section class="mapp">
<div class="map">
<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d51155.389692771896!2d5.025599184083986!3d36.74148558075819!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x128d33405b7371f9%3A0x4dbc1a59829a11bb!2sLocation%20de%20voitures%20Bejaia%20(Danil%20Drive)!5e0!3m2!1sfr!2sdz!4v1773173630570!5m2!1sfr!2sdz" width="1600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
</div>
                                </section>
</main>


<style>
    :root {
    /* Couleurs principales - Passage au bleu #5578a0 */
    --primary: #3377c0;           /* Bleu principal */
    --primary-dark: #345b82;       /* Bleu foncé */
    --primary-light: #86a0bb;      /* Bleu clair */
    --secondary: #343A40;          /* Gris foncé secondaire */
    
    /* Couleurs de fond */
    --bg-white: #FFFFFF;            /* Blanc */
    --bg-light: #F8F9FA;            /* Gris très clair */
    --bg-soft: #e8f0f7;              /* Bleu très clair */
    --bg-dark: #000000;              /* Noir */
    
    /* Couleurs de texte */
    --text-white: #FFFFFF;           /* Blanc */
    --text-black: #000000;           /* Noir */
    --text-dark: #343A40;            /* Gris foncé */
    --text-medium: #6C757D;          /* Gris moyen */
    
    /* Tailles de police */
    --font-size-s: 0.9rem;
    --font-size-m: 1.12rem;
    --font-size-l: 1.5rem;
    --font-size-xl: 2rem;
    --font-size-xxl: 2.3rem;
    
    /* Poids de police */
    --font-weight-normal: 400;
    --font-weight-medium: 500;
    --font-weight-semibold: 600;
    --font-weight-bold: 700;
    
    /* Bordures */
    --border-radius-s: 8px;
    --border-radius-m: 30px;
    --border-radius-l: 50px;
    --border-radius-circle: 50%;
    
    /* Dimensions */
    --site-max-width: 1300px;
}
   /* Contact Section Styles */
.contact {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
  
    padding: 20px;
    width: 100%;
    height: 100vh;
    background: var(--bg-white); 
    
}

.formulaire {
    flex: 2;
    margin:80px;
    
}

.formulaire h1 {
    font-size: 40px; 
    color: var(--text-black);
    margin-bottom: 8px ;
    position: relative;
    padding-bottom: 2px;
    font-style:italic;
    margin-top:-20px;
    
}

.formulaire h1::after {
    content: "";
    position: absolute;
    bottom: 0px;
    left: 0px;
    width: 0px;
    height: 3px;
    background: var(--primary);
    border-radius: 2px;
    transition: width 0.3s ease;
}
.formulaire h1:hover::after{
    width: 100px;
}


.formulaire label {
    display: block;
    margin-bottom: 10px;
    color: var(--primary);
    font-weight: var(--font-weight-medium);
    font-size: 17px;
}

.formulaire label i {
    margin-right: 6px;
    color: var(--text-black);
}

.formulaire input[type="text"],
.formulaire input[type="email"],
.formulaire textarea {
    width: 100%;
    padding: 10px 20px;
    border: 2px solid #e0e0e0;
    border-radius: 20px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: var(--bg-light);
    margin-bottom:15px;
}

.formulaire input[type="text"]:focus,
.formulaire input[type="email"]:focus,
.formulaire textarea:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(85, 120, 160, 0.1);
    background: var(--bg-white);
}

.formulaire textarea {
    min-height: 150px;
    resize: vertical;
}

.formulaire input[type="submit"] {
    background: var(--text-black);
    color: var(--bg-white);
    padding: 14px 35px;
    border: none;
    border-radius: var(--border-radius-m);
    font-size: 16px;
    font-weight: var(--font-weight-semibold);
   
    display: inline-flex;
    align-items: center;
    margin:20px 150px;
    
}

.formulaire input[type="submit"]:hover {
    background: var(--bg-white);
    color:var(--text-dark);
    border: 1px solid var(--primary);

    
}



.informations {
    flex: 1;
    background: var(--bg-soft);
    padding: 80px 30px;
    border-radius: 8px 40px;
    border: 2px solid rgba(8, 29, 53, 0.1);
    margin:60px;
}

.informations h2 {
    font-size: 28px;
    color: var(--text-black);
    margin-bottom: 15px ;
    position: relative;
    padding-bottom: 15px;
}

.informations h2::after {
    content: "";
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 4px;
    background: var(--bg-white);
    border-radius: 2px;
}

.informations p {
    margin: 20px 0;
    color: var(--text-dark);
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 10px 15px;
    background: var(--bg-light);
    border-radius: 10px;
    transition: all 0.3s ease;
}

.informations p:hover {
    transform: translateX(5px);
    box-shadow: 0 5px 15px rgba(85, 120, 160, 0.1);
}

.informations p i {
    width: 30px;
    height: 30px;
    background: var(--text-dark);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 14px;
}

.informations a {
    color: var(--primary);
    text-decoration: none;
    transition: color 0.3s ease;
    flex: 1;
}

.informations a:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.social-links {
    display: flex;
    gap: 15px;
    margin-top: 30px;
    justify-content: center;
}

.social-links a {
    width: 45px;
    height: 45px;
    background: var(--primary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 20px;
    transition: all 0.3s ease;
}

.social-links a:hover {
    background: var(--primary-dark);
    transform: translateY(-5px);
}

/* Responsive pour mobile */
@media screen and (max-width: 900px) {
    .contact {
        flex-direction: column;
        padding: 40px 20px;
    }
    
    .formulaire,
    .informations {
        max-width: 100%;
    }
    
    .informations {
        margin-top: 30px;
    }
    
    .formulaire h1 {
        font-size: 28px;
    }
    
    .informations h2 {
        font-size: 24px;
    }
}

@media screen and (max-width: 480px) {
    .contact {
        padding: 30px 15px;
    }
    
    .informations p {
        flex-direction: column;
        text-align: center;
    }
    
    .formulaire input[type="submit"] {
        width: 100%;
        justify-content: center;
    }
}

/* Styles pour la section véhicules */
/* SECTION VÉHICULES AVEC CARROUSEL */
.vehicules-section {
    padding: 80px 20px;
    background: var(--bg-white);
    border-radius: 0;
    box-shadow: none;
}

.section-content-vehicles {
    max-width: 1300px;
    margin: 0 auto;
    width: 100%;
    text-align: center;
}

.vehicules-section .title {
    display: inline-block;
    text-align: center;
    margin-bottom: 50px;
    font-size: var(--font-size-s);
    font-weight: 300;
    color: #1d5e9f;
    padding: 2px 20px;
    background: hsl(209, 60%, 83%);
    border-radius: var(--border-radius-m);
    border: 1px solid #1d5e9f;
}

.vehicules-section .sous-title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-bold);
    color: var(--text-black);
    font-family: Arial, Helvetica, sans-serif;
    margin-top: -30px;
}

.marque-vehicules-block {
    margin-top: 56px;
    text-align: left;
}

.marque-vehicules-header {
    display: flex;
    justify-content: space-between;
    align-items: end;
    gap: 20px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}

.marque-vehicules-title {
    font-size: var(--font-size-s);
    font-weight: 300;
    color: #1d5e9f;
    margin: 0;
}

.marque-vehicules-name {
    margin-top: 4px;
    font-size: clamp(1.4rem, 2vw, 2rem);
    font-weight: var(--font-weight-bold);
    color: var(--text-black);
}

.marque-vehicules-link {
    color: var(--primary);
    font-weight: var(--font-weight-semibold);
    white-space: nowrap;
}

.marque-vehicules-link:hover {
    color: var(--primary-dark);
}

.marque-vehicules-carousel {
    margin-top: 0;
}

/* CARTE VÉHICULE - RATIO 70% IMAGE / 30% DÉTAILS */
.vehicule-card {
    display: flex;
    flex-direction: column;
    background: var(--bg-white);
    border-radius: var(--border-radius-s);
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
    position: relative;
    border: 1px solid rgba(85, 120, 160, 0.1);
    height: 500px; /* Hauteur fixe pour garantir le ratio */
    min-height: auto;
}

.vehicule-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

/* PARTIE IMAGE - 70% de la hauteur */
.vehicule-image {
    position: relative;
    height: 70%; /* 70% de la carte */
    width: 100%;
    overflow: hidden;
    background: linear-gradient(135deg, #f5f5f5, #e8e8e8);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0; /* Empêche le rétrécissement */
}

.vehicule-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
    display: block;
}

.vehicule-card:hover .vehicule-image img {
    transform: scale(1.1);
}

/* BADGE DISPONIBLE - UNE SEULE DÉFINITION */
.disponible-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: linear-gradient(135deg, #4CAF50, #45a049);
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    z-index: 2;
    box-shadow: 0 3px 10px rgba(76, 175, 80, 0.3);
}


.vehicule-details {
    padding: 18px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: #fff;
}

/* TITRE */
.vehicule-title {
    font-size: 16px;
    font-weight: 600;
    color: #222;
    margin-bottom: 5px;
}

/* SPECS */
.vehicule-specs {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    margin-top: -5px;
}

.spec-item {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #f5f7fa;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    color: #555;
}

.spec-item i {
    color: var(--primary);
    font-size: 13px;
}

/* FOOTER */
.vehicule-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: auto;
  
    padding-top: 0px;
}

/* PRIX */
.vehicule-price {
    display: flex;
    flex-direction: column;
    margin-top: -2px;
}

.vehicule-price .price {
    font-size: 16px;
    font-weight: 700;
    color: #111;
}

.vehicule-price .per-day {
    font-size: 11px;
    color: #777;
}

/* BOUTON */
.btn-reserver {
    background: var(--primary);
    color: white;
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.25s ease;
}

.btn-reserver:hover {
    background: #000;
    color: #fff;
}

.btn-reserver i {
    font-size: 12px;
    transition: transform 0.2s;
}

.btn-reserver:hover i {
    transform: translateX(4px);
}

/* CARROUSEL */
.vehicules-carousel-container {
    position: relative;
    width: 100%;
    margin: 40px 0;
    padding: 0 50px;
}

.vehicules-carousel {
    display: flex;
    gap: 25px;
    overflow-x: auto;
    scroll-behavior: smooth;
    scroll-snap-type: x mandatory;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.vehicules-carousel::-webkit-scrollbar {
    display: none;
}

.vehicules-carousel .vehicule-card {
    flex: 0 0 calc(25% - 19px);
    min-width: calc(25% - 19px);
    scroll-snap-align: start;
}

/* BOUTONS DE NAVIGATION */
.carousel-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 45px;
    height: 45px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    z-index: 10;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.carousel-nav:hover {
    background: var(--primary-dark);
    transform: translateY(-50%) scale(1.1);
}

.carousel-nav.prev {
    left: 0;
}

.carousel-nav.next {
    right: 0;
}

.carousel-nav i {
    font-size: 20px;
}

/* DOTS DE PAGINATION */
.carousel-dots {
    display: flex;
    justify-content: center;
    gap: 12px;
    margin-top: 30px;
}

.carousel-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #ccc;
    cursor: pointer;
    transition: all 0.3s ease;
}

.carousel-dot.active {
    width: 30px;
    border-radius: 5px;
    background: var(--primary);
}

.carousel-dot:hover {
    background: var(--primary-light);
}

/* MESSAGE AUCUN VÉHICULE */
.no-vehicules {
    text-align: center;
    padding: 60px 20px;
    background: var(--bg-white);
    border-radius: var(--border-radius-m);
    border: 2px dashed var(--primary-light);
}

.no-vehicules i {
    font-size: 80px;
    color: var(--primary-light);
    margin-bottom: 20px;
    opacity: 0.5;
}

.no-vehicules h3 {
    font-size: var(--font-size-l);
    color: var(--text-dark);
    margin-bottom: 10px;
}

.no-vehicules p {
    color: var(--text-medium);
}

/* RESPONSIVE */
@media (max-width: 1024px) {
    .vehicules-carousel .vehicule-card {
        flex: 0 0 calc(33.333% - 17px);
        min-width: calc(33.333% - 17px);
    }
    
    .vehicule-card {
        height: 500px;
    }
}

@media (max-width: 768px) {
    .vehicules-carousel-container {
        padding: 0 40px;
    }
    
    .vehicules-carousel .vehicule-card {
        flex: 0 0 calc(50% - 13px);
        min-width: calc(50% - 13px);
    }
    
    .carousel-nav {
        width: 35px;
        height: 35px;
    }
    
    .carousel-nav i {
        font-size: 16px;
    }
    
    .vehicule-card {
        height: 480px;
    }
    
    .vehicule-details {
        padding: 12px 15px;
    }
}

@media (max-width: 480px) {
    .vehicules-carousel .vehicule-card {
        flex: 0 0 calc(100% - 0px);
        min-width: calc(100% - 0px);
    }
    
    .vehicules-carousel-container {
        padding: 0 30px;
    }
    
    .vehicule-card {
        height: 450px;
    }

    .marque-vehicules-header {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Configuration ScrollReveal
    const scrollRevealOption = {
        distance: "50px",
        origin: "bottom",
        duration: 1000,
       
    };

    // ScrollReveal avec S majuscule et vérification du chargement
    ScrollReveal().reveal(".hero-image-wrapper img", {
        ...scrollRevealOption,
        origin: "right",
    });
    ScrollReveal().reveal(".hero-section .hero-details .title", {
        ...scrollRevealOption,
        delay: 500,
    });
    ScrollReveal().reveal(".hero-section .hero-details .subtitle", {
        ...scrollRevealOption,
        delay: 1000,
    });
    ScrollReveal().reveal(".hero-section .hero-details .description", {
        ...scrollRevealOption,
        delay: 1500,
    });
    ScrollReveal().reveal(".header-form form", {
        ...scrollRevealOption,
        delay: 2000,
    });    

    setTimeout(() => {
        if (typeof ScrollReveal !== 'undefined') {
            ScrollReveal().reveal(".about-card", {
                ...scrollRevealOption,
                interval: 500,
            });
        } else {
            console.warn('ScrollReveal non chargé');
        }
    }, 100);
    

    const carousel = document.getElementById('vehiculesCarousel');
    const prevBtn = document.getElementById('prevVehicule');
    const nextBtn = document.getElementById('nextVehicule');
    const dotsContainer = document.getElementById('carouselDots');
    
    if (!carousel || !prevBtn || !nextBtn) {
        console.log('Éléments du carrousel non trouvés');
        return;
    }
    
    let currentIndex = 0;
    let cardsPerView = 4;
    let totalCards = carousel.children.length;
    let cardWidth = 0;
    
    // Fonction pour calculer le nombre de cartes visibles
    function updateCardsPerView() {
        const width = window.innerWidth;
        if (width <= 480) {
            cardsPerView = 1;
        } else if (width <= 768) {
            cardsPerView = 2;
        } else if (width <= 1024) {
            cardsPerView = 3;
        } else {
            cardsPerView = 4;
        }
        
        // Calculer la largeur d'une carte
        const firstCard = carousel.querySelector('.vehicule-card');
        if (firstCard) {
            const style = getComputedStyle(firstCard);
            const marginRight = parseFloat(style.marginRight) || 0;
            cardWidth = firstCard.offsetWidth + marginRight;
        }
    }
    
    // Fonction pour mettre à jour les dots
    function updateDots() {
        if (!dotsContainer) return;
        
        const totalDots = Math.ceil(totalCards / cardsPerView);
        dotsContainer.innerHTML = '';
        
        for (let i = 0; i < totalDots; i++) {
            const dot = document.createElement('div');
            dot.classList.add('carousel-dot');
            if (i === currentIndex) {
                dot.classList.add('active');
            }
            dot.addEventListener('click', () => {
                goToSlide(i);
            });
            dotsContainer.appendChild(dot);
        }
    }
    
    // Fonction pour aller à un slide spécifique
    function goToSlide(index) {
        const maxIndex = Math.ceil(totalCards / cardsPerView) - 1;
        currentIndex = Math.max(0, Math.min(index, maxIndex));
        
        const scrollPosition = currentIndex * cardWidth * cardsPerView;
        carousel.scrollTo({
            left: scrollPosition,
            behavior: 'smooth'
        });
        
        updateDots();
    }
    
    // Navigation
    prevBtn.addEventListener('click', () => {
        if (currentIndex > 0) {
            goToSlide(currentIndex - 1);
        }
    });
    
    nextBtn.addEventListener('click', () => {
        const maxIndex = Math.ceil(totalCards / cardsPerView) - 1;
        if (currentIndex < maxIndex) {
            goToSlide(currentIndex + 1);
        }
    });
    
    // Mettre à jour l'index actif lors du défilement manuel
    let scrollTimeout;
    carousel.addEventListener('scroll', () => {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            const scrollPosition = carousel.scrollLeft;
            const newIndex = Math.round(scrollPosition / (cardWidth * cardsPerView));
            if (newIndex !== currentIndex) {
                currentIndex = newIndex;
                updateDots();
            }
        }, 100);
    });
    
    // Initialisation
    function init() {
        totalCards = carousel.children.length;
        updateCardsPerView();
        updateDots();
        
        // Vérifier si on doit afficher/masquer les boutons
        function checkButtons() {
            if (totalCards <= cardsPerView) {
                prevBtn.style.display = 'none';
                nextBtn.style.display = 'none';
            } else {
                prevBtn.style.display = 'flex';
                nextBtn.style.display = 'flex';
            }
        }
        
        checkButtons();
        window.addEventListener('resize', () => {
            updateCardsPerView();
            checkButtons();
            updateDots();
            goToSlide(0);
        });
    }
    
    init();
});

   document.addEventListener('DOMContentLoaded', function() {
    const grid = document.querySelector('.marques-grid');
    const btnLeft = document.querySelector('.scroll-btn.left');
    const btnRight = document.querySelector('.scroll-btn.right');
    
    // Vérifier si les éléments existent
    if (!grid || !btnLeft || !btnRight) {
        console.log('Éléments de défilement non trouvés');
        return;
    }
    
    // Défilement avec animation
    btnLeft.addEventListener('click', () => {
        grid.scrollBy({ 
            left: -300, 
            behavior: 'smooth' 
        });
    });
    
    btnRight.addEventListener('click', () => {
        grid.scrollBy({ 
            left: 300, 
            behavior: 'smooth' 
        });
    });
    
    // Optionnel : Masquer les boutons si pas de défilement nécessaire
    function checkScrollButtons() {
        if (grid.scrollWidth <= grid.clientWidth) {
            btnLeft.style.display = 'none';
            btnRight.style.display = 'none';
        } else {
            btnLeft.style.display = 'flex';
            btnRight.style.display = 'flex';
        }
    }
    
    checkScrollButtons();
    window.addEventListener('resize', checkScrollButtons);
});
// Filtrage dynamique des véhicules
document.addEventListener('DOMContentLoaded', function() {
    const categoryFilter = document.getElementById('categoryFilter');
    const priceFilter = document.getElementById('priceFilter');
    const transmissionFilter = document.getElementById('transmissionFilter');
    const vehicules = document.querySelectorAll('.vehicule-card');
    
    // Vérifier que les filtres existent
    if (!categoryFilter || !priceFilter || !transmissionFilter) {
        console.log('Les filtres dynamiques ne sont pas présents sur cette page.');
        return;
    }
    
    function filterVehicules() {
        const categoryValue = categoryFilter.value;
        const transmissionValue = transmissionFilter.value;
        const priceValue = priceFilter.value;
        
        // Créer un tableau des véhicules pour le tri
        let vehiculesArray = Array.from(vehicules);
        
        // Filtrer par catégorie
        if (categoryValue) {
            vehiculesArray = vehiculesArray.filter(v => 
                v.dataset.category === categoryValue
            );
        }
        
        // Filtrer par transmission
        if (transmissionValue) {
            vehiculesArray = vehiculesArray.filter(v => 
                v.dataset.transmission === transmissionValue
            );
        }
        
        // Trier par prix
        if (priceValue) {
            vehiculesArray.sort((a, b) => {
                const priceA = parseFloat(a.dataset.price);
                const priceB = parseFloat(b.dataset.price);
                
                if (priceValue === 'asc') {
                    return priceA - priceB;
                } else {
                    return priceB - priceA;
                }
            });
        }
        
        // Masquer tous les véhicules
        vehicules.forEach(v => v.style.display = 'none');
        
        // Afficher les véhicules filtrés
        vehiculesArray.forEach(v => v.style.display = 'block');
        
        // Réorganiser dans la grille
        const grid = document.getElementById('vehiculesGrid');
        vehiculesArray.forEach(v => grid.appendChild(v));
    }
    
    categoryFilter.addEventListener('change', filterVehicules);
    priceFilter.addEventListener('change', filterVehicules);
    transmissionFilter.addEventListener('change', filterVehicules);
});

// Gérer les images manquantes et afficher une image par défaut
document.addEventListener('DOMContentLoaded', function() {
    const vehiculeImages = document.querySelectorAll('.vehicule-image img');
    let imagesChecked = 0;
    let imagesFailed = 0;
    let imagesLoaded = 0;
    
    vehiculeImages.forEach((img, index) => {
        // Afficher le chemin de l'image dans la console pour déboguer
        console.log(`Image ${index + 1}: ${img.src}`);
        
        // Vérifier que l'image a un src valide
        if (!img.src || img.src.trim() === '') {
            console.warn('⚠️ Image sans source:', img);
            updateImagePlaceholder(img);
            return;
        }
        
        // Gérer l'erreur de chargement d'image
        img.addEventListener('error', function() {
            imagesFailed++;
            console.error('❌ Image non trouvée:', this.src);
            updateImagePlaceholder(this);
        }, { once: true });
        
        // Écouter le chargement réussi
        img.addEventListener('load', function() {
            imagesLoaded++;
            console.log('✓ Image chargée:', this.src);
        }, { once: true });
        
        imagesChecked++;
    });

    function updateImagePlaceholder(img) {
        // Créer un SVG placeholder
        const svg = `<svg width="100%" height="100%" viewBox="0 0 400 240" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="bgGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" style="stop-color:#f5f5f5;stop-opacity:1" />
                    <stop offset="100%" style="stop-color:#e8e8e8;stop-opacity:1" />
                </linearGradient>
            </defs>
            <rect width="400" height="240" fill="url(#bgGradient)"/>
            <g transform="translate(200, 120)">
                <ellipse cx="0" cy="20" rx="70" ry="30" fill="#ddd" opacity="0.5"/>
                <rect x="-60" y="-10" width="120" height="35" rx="5" fill="#ccc"/>
                <rect x="-35" y="-30" width="70" height="22" rx="3" fill="#bbb"/>
                <rect x="-30" y="-27" width="20" height="12" rx="2" fill="#e0e0e0" opacity="0.6"/>
                <rect x="10" y="-27" width="20" height="12" rx="2" fill="#e0e0e0" opacity="0.6"/>
                <circle cx="-35" cy="28" r="12" fill="#999"/>
                <circle cx="35" cy="28" r="12" fill="#999"/>
                <circle cx="-35" cy="28" r="8" fill="#666"/>
                <circle cx="35" cy="28" r="8" fill="#666"/>
                <line x1="0" y1="-10" x2="0" y2="25" stroke="#999" stroke-width="1" opacity="0.5"/>
            </g>
            <text x="200" y="200" font-family="Arial, sans-serif" font-size="16" fill="#999" text-anchor="middle">
                Image non disponible
            </text>
        </svg>`;
        
        if (img.parentElement) {
            img.parentElement.innerHTML = svg;
        }
    }
    
    // Afficher un résumé après 2 secondes
    setTimeout(() => {
        console.log(`Résumé: ${imagesChecked} images, ${imagesLoaded} chargées, ${imagesFailed} échouées`);
    }, 2000);
});
</script>

<!-- Inclure le footer -->
<?php include 'includes/footer.php'; ?>