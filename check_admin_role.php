<?php
// check_admin_role.php
require_once __DIR__ . '/config/config.php';

try {
    $pdo = connectDB();
    
    // Vérifier tous les admins
    $stmt = $pdo->query("SELECT id, email, role FROM users WHERE email = 'admin@location.com'");
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<h2>Informations de l'admin</h2>";
        echo "ID: " . $admin['id'] . "<br>";
        echo "Email: " . $admin['email'] . "<br>";
        echo "Rôle actuel: <strong>" . $admin['role'] . "</strong><br>";
        
        if ($admin['role'] !== 'admin') {
            echo "<p style='color: red'>❌ Le rôle n'est pas 'admin' !</p>";
            
            // Proposer la correction
            echo "<form method='post'>";
            echo "<input type='submit' name='fix' value='Corriger le rôle en admin'>";
            echo "</form>";
        } else {
            echo "<p style='color: green'>✅ Le rôle est correctement défini sur 'admin'</p>";
        }
    } else {
        echo "Admin non trouvé avec l'email admin@location.com";
    }
    
    // Correction si demandée
    if (isset($_POST['fix'])) {
        $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
        $stmt->execute(['admin@location.com']);
        echo "<p style='color: green'>✅ Rôle corrigé ! Actualisez la page.</p>";
    }
    
    // Afficher tous les utilisateurs
    echo "<h3>Tous les utilisateurs :</h3>";
    $users = $pdo->query("SELECT id, email, role FROM users");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Email</th><th>Rôle</th></tr>";
    foreach ($users as $user) {
        $color = ($user['role'] === 'admin') ? 'green' : 'black';
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td style='color: $color; font-weight: bold;'>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
?>
