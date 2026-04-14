

<nav class="navbar section-content">
   <h2 class="logo-text">
<span class="logo-black">Loc'</span><span class="logo-yellow">Voiture</span>
</h2>
    
    <ul class="nav-menu">
        <button id="menu-close-button" class="fas fa-times"></button>
        
        <li class="nav-item">
            <a href="<?= SITE_URL ?>index.php" class="nav-link">Accueil</a>
        </li>
        <li class="nav-item">
            <a href="<?= SITE_URL ?>views/voitures/index.php" class="nav-link">Véhicules</a>
        </li>
        <li class="nav-item">
            <a href="<?= SITE_URL ?>views/pages/contact.php" class="nav-link">Contact</a>
        </li>
        
        <?php if(isset($_SESSION['user'])): ?>
            <li class="nav-item">
                <a href="<?= SITE_URL ?>views/reservations/mes_reservations.php" class="nav-link">Mon compte</a>
            </li>
            <li class="nav-item">
                <a href="<?= SITE_URL ?>actions/auth/logout.php" class="nav-link">Déconnexion</a>
            </li>
        <?php else: ?>
            <li class="nav-item">
                <a href="<?= SITE_URL ?>views/auth/login.php" class="nav-link">Connexion</a>
            </li>
            <li class="nav-item">
                <a href="<?= SITE_URL ?>views/auth/register.php" class="nav-link">Inscription</a>
            </li>
        <?php endif; ?>
    </ul>
    
    <button id="menu-open-button" class="fas fa-bars"></button>
</nav>
