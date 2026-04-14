<?php
require_once dirname(__DIR__) . '/config/Database.php';

class User {
    private $Conx_DataBase;

    public function __construct() {
        $this->Conx_DataBase = (new Database())->connect_Db();
    }

    public function getUser($email) {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM users WHERE email = :email");
        $query->bindParam(':email', $email);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function getAdmin() {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM users WHERE role='admin' LIMIT 1");
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function addUser($nom, $prenom, $telephone, $email, $adresse, $ville, $age, $role = 'client', $password = null) {
        $query = $this->Conx_DataBase->prepare("
            INSERT INTO users (nom, prenom, telephone, email, adresse, role, ville, age, password)
            VALUES (:nom, :prenom, :telephone, :email, :adresse, :role, :ville, :age, :password)
        ");
        $query->bindParam(":nom", $nom);
        $query->bindParam(":prenom", $prenom);
        $query->bindParam(":telephone", $telephone);
        $query->bindParam(":email", $email);
        $query->bindParam(":adresse", $adresse);
        $query->bindParam(":role", $role);
        $query->bindParam(":ville", $ville);
        $query->bindParam(":age", $age);
        $query->bindParam(":password", $password);
        try {
            $query->execute();
            return $this->Conx_DataBase->lastInsertId(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }

    // Create a guest user (for guest bookings without login)
    // IMPORTANT: Same guest (same email + phone) = same user_id, can have multiple reservations
    public function createGuestUser($nom, $prenom, $email, $telephone) {
        try {
            // Check if guest user with this email AND phone already exists
            $query = $this->Conx_DataBase->prepare("
                SELECT * FROM users WHERE email = :email AND telephone = :telephone AND role = 'client' LIMIT 1
            ");
            $query->bindParam(':email', $email);
            $query->bindParam(':telephone', $telephone);
            $query->execute();
            $existing = $query->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                // Guest already exists, update nom/prenom in case they're different
                if ($existing['nom'] !== $nom || $existing['prenom'] !== $prenom) {
                    $updateQuery = $this->Conx_DataBase->prepare("
                        UPDATE users SET nom = :nom, prenom = :prenom WHERE id = :id
                    ");
                    $updateQuery->bindParam(':nom', $nom);
                    $updateQuery->bindParam(':prenom', $prenom);
                    $updateQuery->bindParam(':id', $existing['id']);
                    $updateQuery->execute();
                    
                    $existing['nom'] = $nom;
                    $existing['prenom'] = $prenom;
                }
                return $existing;
            }
            
            // Create new guest user
            $insertQuery = $this->Conx_DataBase->prepare("
                INSERT INTO users (nom, prenom, email, telephone, role, password)
                VALUES (:nom, :prenom, :email, :telephone, 'client', '')
            ");
            $insertQuery->bindParam(':nom', $nom);
            $insertQuery->bindParam(':prenom', $prenom);
            $insertQuery->bindParam(':email', $email);
            $insertQuery->bindParam(':telephone', $telephone);
            
            if ($insertQuery->execute()) {
                return [
                    'id' => $this->Conx_DataBase->lastInsertId(),
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'telephone' => $telephone,
                    'role' => 'client'
                ];
            }
            return null;
        } catch (PDOException $e) {
            return null;
        }
    }
}
?>