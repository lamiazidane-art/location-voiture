<?php
require_once __DIR__ . '/../../config/config.php';
$page_title = "Vérification email - " . SITE_NAME;


$message = '';
$error = '';

if (isset($_GET['token'])) {
    $token = cleanData($_GET['token']);
    
    try {
        $pdo = connectDB();
        
        // Vérifier le token
        $stmt = $pdo->prepare("SELECT id FROM users WHERE verification_token = ? AND email_verified = 0");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Valider l'email
            $stmt = $pdo->prepare("UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $message = "Votre email a été vérifié avec succès ! Vous pouvez maintenant vous connecter.";
            
            // Redirection après 3 secondes
            header("refresh:3;url=login.php?verified=1");
        } else {
            $error = "Token invalide ou email déjà vérifié.";
        }
    } catch (PDOException $e) {
        error_log("Erreur vérification: " . $e->getMessage());
        $error = "Une erreur est survenue. Veuillez réessayer.";
    }
} else {
    $error = "Token de vérification manquant.";
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="auth-container">
    <div class="auth-form" style="max-width: 450px; text-align: center;">
        <h1 class="form-title">Vérification Email</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= $message ?></div>
            <p>Vous allez être redirigé vers la page de connexion...</p>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
            <p><a href="register.php" class="btn-submit" style="display: inline-block; width: auto; padding: 10px 20px;">Créer un compte</a></p>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
