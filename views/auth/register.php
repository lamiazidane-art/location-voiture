<?php
require_once __DIR__ . '/../../config/config.php'; // D'abord inclure la configuration
$page_title = "Inscription - " . SITE_NAME;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = cleanData($_POST['nom'] ?? '');
    $prenom = cleanData($_POST['prenom'] ?? '');
    $email = cleanData($_POST['email'] ?? '');
    $telephone = cleanData($_POST['telephone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
   
    // Validation
    $errors = [];
    
    // Validation nom (pas de chiffres)
    if (empty($nom)) {
        $errors[] = "Le nom est requis";
    } elseif (!preg_match("/^[a-zA-ZÀ-ÿ\s\-']+$/u", $nom)) {
        $errors[] = "Le nom ne doit contenir que des lettres";
    }
    
    // Validation prénom (pas de chiffres)
    if (empty($prenom)) {
        $errors[] = "Le prénom est requis";
    } elseif (!preg_match("/^[a-zA-ZÀ-ÿ\s\-']+$/u", $prenom)) {
        $errors[] = "Le prénom ne doit contenir que des lettres";
    }
    
    // Validation email
    if (empty($email)) {
        $errors[] = "L'email est requis";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email invalide";
    }
    
    // Validation téléphone (optionnel mais doit être valide si fourni)
    if (!empty($telephone) && !preg_match("/^[0-9\+\-\s]{10,}$/", $telephone)) {
        $errors[] = "Numéro de téléphone invalide";
    }
    
    // Validation mot de passe
    if (empty($password)) {
        $errors[] = "Le mot de passe est requis";
    } elseif (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une majuscule";
    } elseif (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une minuscule";
    } elseif (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre";
    }
    
    // Validation confirmation
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    if (empty($errors)) {
        try {
            $pdo = connectDB();
            
            // Vérifier si l'email existe déjà
            if (emailExists($pdo, $email)) {
                $errors[] = "Cet email est déjà utilisé";
            } else {
                // Hasher le mot de passe
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Générer un token de vérification
                $verification_token = generateToken();
                
                // Insérer l'utilisateur
                $sql = "INSERT INTO users (nom, prenom, email, telephone, password, verification_token, email_verified) 
                        VALUES (?, ?, ?, ?, ?, ?, 0)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $nom, $prenom, $email, $telephone, $hashed_password, $verification_token
                ]);
                
                $user_id = $pdo->lastInsertId();
                
                // Envoyer l'email de vérification
                $verification_link = SITE_URL . "views/auth/verify-email.php?token=" . $verification_token;
                $subject = "Vérification de votre email - " . SITE_NAME;
                $message = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .button { background: #FF8C00; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <h2>Bienvenue " . htmlspecialchars($prenom) . " !</h2>
                        <p>Merci de vous être inscrit sur " . SITE_NAME . ". Veuillez vérifier votre adresse email en cliquant sur le lien ci-dessous :</p>
                        <p><a href='$verification_link' class='button'>Vérifier mon email</a></p>
                        <p>Ou copiez ce lien : $verification_link</p>
                        <p>Ce lien expirera dans " . VERIFICATION_EXPIRY . " heures.</p>
                    </div>
                </body>
                </html>
                ";
                
                sendEmail($email, $subject, $message);
                
                $success = "Inscription réussie ! Un email de vérification vous a été envoyé.";
                
                // Redirection après 3 secondes
                header("refresh:3;url=login.php?registered=1");
            }
        } catch (PDOException $e) {
            error_log("Erreur inscription: " . $e->getMessage());
            $errors[] = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
    
    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="auth-wrapper">
    <!-- Utilisation des classes existantes du CSS -->
    <div class="auth-card" style="max-width: 600px;">
        <!-- Brand -->
        <div class="auth-brand">
            <div class="brand-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h2 class="brand-name">Créer un <span>compte</span></h2>
            <p class="brand-tagline">Rejoignez-nous pour louer votre prochaine voiture</p>
        </div>
        
        <!-- Messages d'alerte avec les classes existantes -->
        <?php if ($error): ?>
            <div class="alert-message error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $error ?></span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert-message success">
                <i class="fas fa-check-circle"></i>
                <span><?= $success ?></span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <!-- Formulaire avec les classes existantes -->
        <form method="POST" action="" class="auth-form">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="nom">
                        <i class="fas fa-user"></i>
                        Nom *
                    </label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" 
                           placeholder="Votre nom" required 
                           pattern="[a-zA-ZÀ-ÿ\s\-']+" title="Le nom ne doit contenir que des lettres">
                </div>
                
                <div class="form-group">
                    <label for="prenom">
                        <i class="fas fa-user"></i>
                        Prénom *
                    </label>
                    <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" 
                           placeholder="Votre prénom" required 
                           pattern="[a-zA-ZÀ-ÿ\s\-']+" title="Le prénom ne doit contenir que des lettres">
                </div>
            </div>
            
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i>
                    Email *
                </label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                       placeholder="exemple@email.com" required>
            </div>
            
            <div class="form-group">
                <label for="telephone">
                    <i class="fas fa-phone"></i>
                    Téléphone
                </label>
                <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>" 
                       placeholder="0555 12 34 56" 
                       pattern="[0-9\+\-\s]{10,}" title="Format: 0555123456 ou +213555123456">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Mot de passe *
                    </label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" 
                               placeholder="••••••••" required>
                        <i class="fas fa-eye toggle-password" data-target="password"></i>
                    </div>
                    <small style="display: block; margin-top: 5px; color: #999; font-size: 0.85rem;">8 caractères min, 1 majuscule, 1 minuscule, 1 chiffre</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i>
                        Confirmer *
                    </label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password" 
                               placeholder="••••••••" required>
                        <i class="fas fa-eye toggle-password" data-target="confirm_password"></i>
                    </div>
                </div>
            </div>
            
            <!-- Checkbox avec style existant -->
            <div class="form-group" style="margin: 20px 0;">
                <label class="checkbox-label" style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" name="terms" required>
                    <span class="checkbox-custom"></span>
                    <span style="color: #666; font-size: 14px;">J'accepte les <a href="conditions.php" style="color: var(--primary);">conditions d'utilisation</a></span>
                </label>
            </div>
            
            <!-- Bouton avec la classe btn-login existante -->
            <button type="submit" class="btn-login">
                <span>S'inscrire</span>
                <i class="fas fa-user-plus"></i>
            </button>
        </form>
        
        <!-- Séparateur avec classe existante -->
        <div class="separator">
            <span>ou</span>
        </div>
        
        <!-- Lien de connexion avec classes existantes -->
        <div class="register-link">
            <p>Déjà inscrit ?</p>
            <a href="login.php" class="btn-register">
                <i class="fas fa-sign-in-alt"></i>
                Se connecter
            </a>
        </div>
    </div>
</div>

<!-- Styles minimaux uniquement pour la grille 2 colonnes -->
<style>
/* Seulement ce qui n'existe pas dans le CSS global */
@media (max-width: 768px) {
    div[style*="grid-template-columns: 1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>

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

