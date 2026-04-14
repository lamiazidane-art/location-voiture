<?php
require_once dirname(__DIR__) . '/config/Database.php';

class Guest {
    private $Conx_DataBase;

    public function __construct() {
        $this->Conx_DataBase = (new Database())->connect_Db();
    }

    // Créer un nouveau guest
    public function createGuest($nom, $email, $telephone) {
        try {
            $query = $this->Conx_DataBase->prepare("
                INSERT INTO guests (nom, email, telephone)
                VALUES (:nom, :email, :telephone)
            ");
            
            $query->bindParam(':nom', $nom);
            $query->bindParam(':email', $email);
            $query->bindParam(':telephone', $telephone);
            
            if ($query->execute()) {
                return [
                    'id' => $this->Conx_DataBase->lastInsertId(),
                    'nom' => $nom,
                    'email' => $email,
                    'telephone' => $telephone
                ];
            }
            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    // Récupérer guest par email et téléphone
    public function getGuestByEmailAndPhone($email, $telephone) {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT * FROM guests 
                WHERE email = :email AND telephone = :telephone 
                LIMIT 1
            ");
            
            $query->bindParam(':email', $email);
            $query->bindParam(':telephone', $telephone);
            $query->execute();
            
            return $query->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }

    // Ajouter ou obtenir un guest (get or create pattern)
    public function getOrCreateGuest($nom, $email, $telephone) {
        // Try to get existing guest
        $existingGuest = $this->getGuestByEmailAndPhone($email, $telephone);
        
        if ($existingGuest) {
            // Update nom if different
            if ($existingGuest['nom'] !== $nom) {
                $this->updateGuestName($existingGuest['id'], $nom);
                $existingGuest['nom'] = $nom;
            }
            return $existingGuest;
        }
        
        // Create new guest
        return $this->createGuest($nom, $email, $telephone);
    }

    // Mettre à jour le nom du guest
    private function updateGuestName($id, $nom) {
        try {
            $query = $this->Conx_DataBase->prepare("
                UPDATE guests SET nom = :nom WHERE id = :id
            ");
            
            $query->bindParam(':id', $id);
            $query->bindParam(':nom', $nom);
            
            return $query->execute();
        } catch (Exception $e) {
            return false;
        }
    }

    // Récupérer guest par ID
    public function getGuestById($id) {
        try {
            $query = $this->Conx_DataBase->prepare("SELECT * FROM guests WHERE id = :id");
            $query->bindParam(':id', $id);
            $query->execute();
            return $query->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return null;
        }
    }
}
?>
