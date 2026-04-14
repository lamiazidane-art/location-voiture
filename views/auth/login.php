<?php
require_once __DIR__ . '/../../config/config.php';
$page_title = "Connexion - " . SITE_NAME;



$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanData($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs";
    } else {
        try {
            $pdo = connectDB();
            
            // Récupérer l'utilisateur
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // Vérifier si l'email est vérifié
                if (!$user['email_verified']) {
                    $error = "Veuillez vérifier votre email avant de vous connecter. <a href='resend-verification.php?email=" . urlencode($email) . "'>Renvoyer l'email de vérification</a>";
                } else {
                    // Connexion réussie
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_prenom'] = $user['prenom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Remember me (30 jours)
                    if ($remember) {
                        $token = generateToken();
                        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                        
                        // Stocker le token (à implémenter si vous voulez)
                        // $pdo->prepare("UPDATE users SET remember_token = ?, remember_expires = ? WHERE id = ?")->execute([$token, $expires, $user['id']]);
                        
                        setcookie('remember_token', $token, time() + (86400 * 30), '/', '', false, true);
                    }
                    
                    // Redirection selon le rôle
                   if ($user['role'] === 'admin') {
    redirect(SITE_URL . 'views/admin/dashboard.php');
}else {
                        redirect(SITE_URL . 'index.php');
                    }
                }
            } else {
                $error = "Email ou mot de passe incorrect";
            }
        } catch (PDOException $e) {
            error_log("Erreur connexion: " . $e->getMessage());
            $error = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="auth-wrapper">
    <!-- Forme décorative -->
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    
    <div class="auth-card">
        <!-- Logo / Brand -->
        <div class="auth-brand">
            <div class="brand-icon">
                <i class="fas fa-car"></i>
            </div>
            <h2 class="brand-name">Loc'<span>Voiture</span></h2>
            <p class="brand-tagline">Bienvenue ! Connectez-vous pour continuer</p>
        </div>
        
        <!-- Messages d'alerte -->
        <?php if ($error): ?>
            <div class="alert-message error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $error ?></span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['registered'])): ?>
            <div class="alert-message success">
                <i class="fas fa-check-circle"></i>
                <span>Inscription réussie ! Veuillez vérifier votre email.</span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['verified'])): ?>
            <div class="alert-message success">
                <i class="fas fa-check-circle"></i>
                <span>Email vérifié avec succès ! Vous pouvez maintenant vous connecter.</span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['reset'])): ?>
            <div class="alert-message success">
                <i class="fas fa-check-circle"></i>
                <span>Mot de passe réinitialisé avec succès !</span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire de connexion -->
        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i>
                    Adresse email
                </label>
                <input type="email" id="email" name="email" 
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                       placeholder="exemple@email.com" required>
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i>
                    Mot de passe
                </label>
                <div class="password-field">
                    <input type="password" id="password" name="password" 
                           placeholder="••••••••" required>
                    <i class="fas fa-eye toggle-password" data-target="password"></i>
                </div>
            </div>
            
            <div class="form-options">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember">
                    <span class="checkbox-custom"></span>
                    Se souvenir de moi
                </label>
                <a href="forgot-password.php" class="forgot-link">
                    <i class="fas fa-key"></i>
                    Mot de passe oublié ?
                </a>
            </div>
            
            <button type="submit" class="btn-login">
                <span>Se connecter</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>
        
        <!-- Séparateur -->
        <div class="separator">
            <span>ou</span>
        </div>
        
        <!-- Lien d'inscription -->
        <div class="register-link">
            <p>Pas encore de compte ?</p>
            <a href="register.php" class="btn-register">
                <i class="fas fa-user-plus"></i>
                Créer un compte
            </a>
        </div>
    </div>
</div>



<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    document.querySelectorAll('.toggle-password').forEach(icon => {
        icon.addEventListener('click', function() {
            const target = document.getElementById(this.dataset.target);
            const type = target.getAttribute('type') === 'password' ? 'text' : 'password';
            target.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    });
    
    // Close alerts
    document.querySelectorAll('.close-alert').forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.alert-message').remove();
        });
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
