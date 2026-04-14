<?php
require_once __DIR__ . '/../../config/config.php';
$page_title = "Mot de passe oublié - " . SITE_NAME;

// Initialiser les variables
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanData($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = "Veuillez entrer votre email";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide";
    } else {
        try {
            $pdo = connectDB();
            
            // Vérifier si l'email existe
            $stmt = $pdo->prepare("SELECT id, nom, prenom FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Générer un token de réinitialisation
                $reset_token = generateToken();
                $expires = date('Y-m-d H:i:s', strtotime('+' . RESET_EXPIRY . ' hours'));
                
                // Sauvegarder le token
                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE id = ?");
                $stmt->execute([$reset_token, $expires, $user['id']]);
                
                // Envoyer l'email
                $reset_link = SITE_URL . "views/auth/reset-password.php?token=" . $reset_token;
                $subject = "Réinitialisation de votre mot de passe - " . SITE_NAME;
                $message = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .button { background: #FF8C00; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <h2>Bonjour " . htmlspecialchars($user['prenom']) . ",</h2>
                        <p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous pour procéder :</p>
                        <p><a href='$reset_link' class='button'>Réinitialiser mon mot de passe</a></p>
                        <p>Ou copiez ce lien : $reset_link</p>
                        <p>Ce lien expirera dans " . RESET_EXPIRY . " heure(s).</p>
                        <p>Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.</p>
                    </div>
                </body>
                </html>
                ";
                
                sendEmail($email, $subject, $message);
            }
            
            // Toujours afficher un message de succès (sécurité)
            $success = "Si votre email existe dans notre base de données, vous recevrez un lien de réinitialisation dans quelques instants.";
            
        } catch (PDOException $e) {
            error_log("Erreur forgot password: " . $e->getMessage());
            $error = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card" style="max-width: 450px;">
        <!-- Logo / Brand -->
        <div class="auth-brand">
            <div class="brand-icon">
                <i class="fas fa-key"></i>
            </div>
            <h2 class="brand-name">Mot de passe <span>oublié</span></h2>
            <p class="brand-tagline">Entrez votre email pour réinitialiser votre mot de passe</p>
        </div>
        
        <!-- Messages d'alerte -->
        <?php if (!empty($error)): ?>
            <div class="alert-message error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $error ?></span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert-message success">
                <i class="fas fa-check-circle"></i>
                <span><?= $success ?></span>
                <button type="button" class="close-alert"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="auth-form">
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i>
                    Votre adresse email
                </label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                       placeholder="exemple@email.com" required>
                <small style="display: block; margin-top: 5px; color: #999; font-size: 0.85rem;">
                    Vous recevrez un lien pour réinitialiser votre mot de passe.
                </small>
            </div>
            
            <button type="submit" class="btn-login" style="background: var(--primary);">
                <span>Envoyer le lien</span>
                <i class="fas fa-paper-plane"></i>
            </button>
        </form>
        
        <!-- Séparateur -->
        <div class="separator">
            <span>ou</span>
        </div>
        
        <!-- Liens -->
        <div class="register-link">
            <p><a href="login.php" style="color: var(--primary);">Retour à la connexion</a></p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Close alerts
    document.querySelectorAll('.close-alert').forEach(button => {
        button.addEventListener('click', function() {
            this.closest('.alert-message').remove();
        });
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>

