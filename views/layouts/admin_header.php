<?php
// admin_layout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// VÃ©rification du rÃ´le admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /location/index.php');
    exit();
}

// Variables par dÃ©faut
$page_title = $page_title ?? "Administration";
?>

<!DOCTYPE html>
<!DOCTYPE html>
<html lang="fr" class="<?= isset($_COOKIE['admin_theme']) ? $_COOKIE['admin_theme'] : 'dark' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Loc'Voiture Admin</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- CSS Admin -->
    <link rel="stylesheet" href="/location/assets/css/admin.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar (fixe) -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h2 class="logo-text">
                    <span class="logo-black">Loc'</span><span class="logo-yellow">Voiture</span>
                </h2>
                <p class="admin-role">Administrateur</p>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                        <a href="/location/views/admin/dashboard.php">
                            <i class="fas fa-chart-pie"></i>
                            <span>Tableau de bord</span>
                        </a>
                    </li>
                    <li class="<?= basename($_SERVER['PHP_SELF']) == 'voiture.php' ? 'active' : '' ?>">
                        <a href="/location/views/admin/voitures/index.php">
                            <i class="fas fa-car"></i>
                            <span>VÃ©hicules</span>
                        </a>
                    </li>
                    <li class="<?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
                        <a href="/location/views/admin/categories/index.php">
                            <i class="fas fa-tags"></i>
                            <span>CatÃ©gories</span>
                        </a>
                    </li>
                    <li class="<?= strpos($_SERVER['PHP_SELF'], '/marques/') !== false ? 'active' : '' ?>">
                        <a href="/location/views/admin/marques/index.php">
                            <i class="fas fa-industry"></i>
                            <span>Marques</span>
                        </a>
                    </li>
                    <li class="<?= basename($_SERVER['PHP_SELF']) == 'reservation.php' ? 'active' : '' ?>">
                        <a href="/location/views/admin/reservations/index.php">
                            <i class="fas fa-calendar-check"></i>
                            <span>RÃ©servations</span>
                        </a>
                    </li>
                  
                   
                    <li class="<?= basename($_SERVER['PHP_SELF']) == 'utilisateurs.php' ? 'active' : '' ?>">
                        <a href="/location/views/admin/users/index.php">
                            <i class="fas fa-users"></i>
                            <span>Utilisateurs</span>
                        </a>
                    </li>
                    <li class="<?= basename($_SERVER['PHP_SELF']) == 'parametres.php' ? 'active' : '' ?>">
                        <a href="/location/views/admin/statistiques/index.php">
                            <i class="fas fa-cog"></i>
                            <span>ParamÃ¨tres</span>
                        </a>
                    </li>
                    <li class="logout-item">
                        <a href="/location/actions/auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>DÃ©connexion</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <div class="admin-info">
                    <i class="fas fa-user-circle"></i>
                    <div>
                        <p class="admin-name"><?= htmlspecialchars(($_SESSION['user_prenom'] ?? '') . ' ' . ($_SESSION['user_nom'] ?? '')) ?></p>
                        <p class="admin-email"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content (change selon la page) -->
        <main class="admin-main">
            <header class="main-header">
                <h1 class="page-title"><?= $page_title ?></h1>
                <div class="header-actions">
                    <button class="mode-switch" title="Changer le thÃ¨me">
                        <i class="fas fa-moon"></i>
                    </button>
                    <span class="date-display">
                        <i class="far fa-calendar-alt"></i>
                        <span><?= date('d/m/Y') ?></span>
                    </span>
                </div>
            </header>

            <!-- Messages d'alerte -->
            <?php if (isset($_SESSION["success"])): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $_SESSION["success"] ?></span>
                    <button class="close-alert"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION["success"]); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION["error"])): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $_SESSION["error"] ?></span>
                    <button class="close-alert"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION["error"]); ?>
            <?php endif; ?>

            <!-- CONTENU SPÃ‰CIFIQUE DE LA PAGE -->
            <?= $content ?>
        </main>
    </div>

    <!-- Menu toggle pour mobile -->
    <button id="menu-toggle" class="menu-toggle">
        <i class="fas fa-bars"></i>
    </button>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modeSwitch = document.querySelector('.mode-switch');
        const html = document.documentElement;
        
        // Initialisation : mettre la bonne icÃ´ne selon le thÃ¨me actuel
        function updateThemeIcon() {
            const icon = modeSwitch.querySelector('i');
            if (html.classList.contains('dark')) {
                icon.classList.remove('fa-sun');
                icon.classList.add('fa-moon');
            } else {
                icon.classList.remove('fa-moon');
                icon.classList.add('fa-sun');
            }
        }
        
        // Appeler au chargement
        updateThemeIcon();
        
        if (modeSwitch) {
            modeSwitch.addEventListener('click', function() {
                // Changer le thÃ¨me
                if (html.classList.contains('dark')) {
                    html.classList.remove('dark');
                    html.classList.add('light');
                    // Sauvegarder dans un cookie (valable 30 jours)
                    document.cookie = "admin_theme=light; path=/; max-age=" + (30 * 24 * 60 * 60);
                } else {
                    html.classList.remove('light');
                    html.classList.add('dark');
                    // Sauvegarder dans un cookie
                    document.cookie = "admin_theme=dark; path=/; max-age=" + (30 * 24 * 60 * 60);
                }
                
                // Mettre Ã  jour l'icÃ´ne
                updateThemeIcon();
            });
        }

        // Close alerts
        document.querySelectorAll('.close-alert').forEach(button => {
            button.addEventListener('click', function() {
                const alert = this.closest('.alert');
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        });

        // Auto close alerts after 5 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Menu toggle for mobile
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.querySelector('.admin-sidebar');
        
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
                
                const icon = this.querySelector('i');
                if (sidebar.classList.contains('show')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            });
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !menuToggle?.contains(e.target)) {
                    sidebar.classList.remove('show');
                    if (menuToggle) {
                        menuToggle.querySelector('i').classList.remove('fa-times');
                        menuToggle.querySelector('i').classList.add('fa-bars');
                    }
                }
            }
        });

        // Ajuster le padding quand on redimensionne
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                sidebar.classList.remove('show');
                if (menuToggle) {
                    menuToggle.querySelector('i').classList.remove('fa-times');
                    menuToggle.querySelector('i').classList.add('fa-bars');
                }
            }
        });
    });
</script>
</body>
</html>


