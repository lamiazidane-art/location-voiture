<?php
require_once __DIR__ . '/../../config/config.php';
$page_title = "Réinitialisation mot de passe - " . SITE_NAME;


$error = '';
$success = '';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = "Token de réinitialisation manquant.";
} else {
    try {
        $pdo = connectDB();
        
        // Vérifier le token
        $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expire > NOW()");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = "Token invalide ou expiré.";
        }
    } catch (PDOException $e) {
        error_log("Erreur reset password: " . $e->getMessage());
        $error = "Une erreur est survenue.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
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
    
    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Mettre à jour le mot de passe et supprimer le token
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expire = NULL WHERE reset_token = ?");
            $stmt->execute([$hashed_password, $token]);
            
            $success = "Mot de passe réinitialisé avec succès !";
            
            // Redirection après 3 secondes
            header("refresh:3;url=login.php?reset=1");
            
        } catch (PDOException $e) {
            error_log("Erreur update password: " . $e->getMessage());
            $error = "Une erreur est survenue.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="auth-container">
    <div class="auth-form" style="max-width: 450px;">
        <h1 class="form-title">Nouveau mot de passe</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
            <p>Vous allez être redirigé vers la page de connexion...</p>
        <?php endif; ?>
        
        <?php if (empty($success) && empty($error) && $token): ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="password">Nouveau mot de passe</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" required>
                        <i class="fas fa-eye toggle-password" data-target="password"></i>
                    </div>
                    <small>8 caractères min, 1 majuscule, 1 minuscule, 1 chiffre</small>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe</label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <i class="fas fa-eye toggle-password" data-target="confirm_password"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">Réinitialiser</button>
            </form>
        <?php endif; ?>
        
        <p class="auth-links">
            <a href="login.php">Retour à la connexion</a>
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.toggle-password').forEach(icon => {
        icon.addEventListener('click', function() {
            const target = document.getElementById(this.dataset.target);
            const type = target.getAttribute('type') === 'password' ? 'text' : 'password';
            target.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
