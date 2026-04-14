

<?php
// Constantes du site
define('SITE_NAME', 'Location Voitures DZ');
define('SITE_URL', 'http://localhost/location/');
define('BASE_PATH', realpath(__DIR__ . '/..'));
define('ADMIN_EMAIL', 'admin@location.com');

// Configuration email pour les notifications
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'lamiazidane213@gmail.com');
define('SMTP_PASS', 'cgen lnmz yqiu gnqa'); // Votre mot de passe d'application
define('SMTP_FROM', 'Location Voitures <noreply@locationvoituresdz.com>');

// Mode développement (true = pas d'envoi réel, false = envoi réel)
define('DEV_MODE', true);

// Configuration sécurité
define('VERIFICATION_EXPIRY', 24); // heures
define('RESET_EXPIRY', 1); // heures
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 15); // minutes

// Session
session_start();
date_default_timezone_set('Africa/Algiers');

// Connexion à la base de données
function connectDB() {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=location;charset=utf8mb4", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        die("Erreur de connexion: " . $e->getMessage());
    }
}

// Fonctions utilitaires
function cleanData($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Vérifier si l'email existe déjà
function emailExists($pdo, $email, $exclude_id = null) {
    $sql = "SELECT id FROM users WHERE email = ?";
    $params = [$email];
    
    if ($exclude_id) {
        $sql .= " AND id != ?";
        $params[] = $exclude_id;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() !== false;
}

// NOUVELLE FONCTION avec PHPMailer (remplace l'ancienne)
function sendEmail($to, $subject, $message) {
    // Mode développement : afficher l'email à l'écran
    if (DEV_MODE) {
        // Extraire le lien du message
        preg_match('/https?:\/\/[^\s"\']+/', $message, $matches);
        $link = $matches[0] ?? '';
        
        echo "<div style='background: #fff3e0; border: 2px solid #FF8C00; padding: 20px; margin: 20px auto; max-width: 600px; border-radius: 10px; font-family: Arial, sans-serif; box-shadow: 0 4px 8px rgba(0,0,0,0.1);'>";
        echo "<h3 style='color: #FF8C00; margin-top: 0; border-bottom: 2px solid #FF8C00; padding-bottom: 10px;'>📧 MODE DÉVELOPPEMENT - Email simulé</h3>";
        echo "<table style='width: 100%; border-collapse: collapse;'>";
        echo "<tr><td style='padding: 8px 0; font-weight: bold; width: 100px;'>À :</td><td style='padding: 8px 0;'>$to</td></tr>";
        echo "<tr><td style='padding: 8px 0; font-weight: bold;'>Sujet :</td><td style='padding: 8px 0;'>$subject</td></tr>";
        echo "</table>";
        echo "<div style='background: white; padding: 15px; border-radius: 5px; border: 1px solid #ddd; margin-top: 10px;'>$message</div>";
        
        if ($link) {
            echo "<div style='margin-top: 15px; background: #e8f5e9; padding: 12px; border-radius: 5px; border-left: 4px solid #2e7d32;'>";
            echo "<strong>🔗 LIEN DIRECT À UTILISER :</strong><br>";
            echo "<a href='$link' style='color: #2e7d32; word-break: break-all;' target='_blank'>$link</a>";
            echo "</div>";
        }
        
        echo "<p style='color: #666; font-size: 0.9em; margin-top: 15px; border-top: 1px solid #ddd; padding-top: 10px;'>";
        echo "⚠️ En production, cet email serait réellement envoyé via Gmail.<br>";
        echo "<small>Pour tester en vrai, mettez DEV_MODE = false dans config.php</small>";
        echo "</p>";
        echo "</div>";
        
        return true;
    }
    
    // Mode production : envoi réel avec PHPMailER (via Composer)
    require_once __DIR__ . '/../vendor/autoload.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Configuration du serveur SMTP (Gmail)
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Expéditeur et destinataire
        $mail->setFrom(SMTP_USER, SITE_NAME);
        $mail->addAddress($to);
        
        // Contenu
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $message));
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur d'envoi d'email: " . $mail->ErrorInfo);
        return false;
    }
}

// Fonction pour afficher les liens de vérification directement
function showVerificationLinks($email, $token) {
    if (DEV_MODE) {
        $verification_link = SITE_URL . "views/auth/verify-email.php?token=" . $token;
        echo "<div style='background: #e8f5e9; padding: 15px; margin: 10px 0; border-left: 4px solid #2e7d32; border-radius: 5px;'>";
        echo "<strong>✅ LIEN DE VÉRIFICATION :</strong><br>";
        echo "<a href='$verification_link' style='color: #2e7d32;' target='_blank'>$verification_link</a>";
        echo "</div>";
    }
}
?>
