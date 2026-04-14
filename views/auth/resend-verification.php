<?php
require_once __DIR__ . '/../../config/config.php';
$page_title = "Renvoyer vérification - " . SITE_NAME;


$error = '';
$success = '';
$email = $_GET['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanData($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide";
    } else {
        try {
            $pdo = connectDB();
            
            // Vérifier si l'email existe et n'est pas vérifié
            $stmt = $pdo->prepare("SELECT id, nom, prenom FROM users WHERE email = ? AND email_verified = 0");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Générer un nouveau token
                $verification_token = generateToken();
                
                // Mettre à jour le token
                $stmt = $pdo->prepare("UPDATE users SET verification_token = ? WHERE id = ?");
                $stmt->execute([$verification_token, $user['id']]);
                
                // Renvoyer l'email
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
                        <h2>Bonjour " . htmlspecialchars($user['prenom']) . ",</h2>
                        <p>Voici un nouveau lien pour vérifier votre adresse email :</p>
                        <p><a href='$verification_link' class='button'>Vérifier mon email</a></p>
                        <p>Ou copiez ce lien : $verification_link</p>
                        <p>Ce lien expirera dans " . VERIFICATION_EXPIRY . " heures.</p>
                    </div>
                </body>
                </html>
                ";
                
                sendEmail($email, $subject, $message);
                
                $success = "Un nouvel email de vérification a été envoyé.";
            } else {
                // Ne pas révéler si l'email existe ou est déjà vérifié
                $success = "Si votre email est enregistré et non vérifié, vous recevrez un email.";
            }
            
        } catch (PDOException $e) {
            error_log("Erreur resend verification: " . $e->getMessage());
            $error = "Une erreur est survenue.";
        }
    }
}

include __DIR__ . '/../layouts/header.php';
?>

<div class="auth-container">
    <div class="auth-form" style="max-width: 450px;">
        <h1 class="form-title">Renvoyer la vérification</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Votre adresse email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
            </div>
            
            <button type="submit" class="btn-submit">Renvoyer</button>
        </form>
        
        <p class="auth-links">
            <a href="login.php">Retour à la connexion</a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>

