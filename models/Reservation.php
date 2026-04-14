<?php
require_once dirname(__DIR__) . '/config/Database.php';
require_once __DIR__ . '/Voiture.php';

class Reservation {
    private $Conx_DataBase;

    public function __construct() {
        $this->Conx_DataBase = (new Database())->connect_Db();
    }

    // Récupérer toutes les réservations
    public function getAllReservations() {
        $query = $this->Conx_DataBase->prepare("
            SELECT r.*, u.nom, u.prenom, v.modele
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            JOIN voitures v ON r.voiture_id = v.id
        ");
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer une réservation par ID
    public function getReservationById($id) {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM reservations WHERE id = :id");
        $query->bindParam(':id', $id);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Récupérer les réservations d’un utilisateur
    public function getUserReservations($user_id) {
        $query = $this->Conx_DataBase->prepare("
            SELECT r.*, v.modele
            FROM reservations r
            JOIN voitures v ON r.voiture_id = v.id
            WHERE r.user_id = :user_id
        ");
        $query->bindParam(':user_id', $user_id);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ajouter une réservation
    public function addReservation($user_id, $voiture_id, $date_debut, $date_fin, $lieuPriseEnCharge, $lieuRetour, $statut = 'en_attente', $prix_total = null, $but_location = null) {
        $query = $this->Conx_DataBase->prepare("
            INSERT INTO reservations 
            (user_id, voiture_id, date_debut, date_fin, prix_total, statut, lieuPriseEnCharge, lieuRetour, but_location)
            VALUES (:user_id, :voiture_id, :date_debut, :date_fin, :prix_total, :statut, :lieuPriseEnCharge, :lieuRetour, :but_location)
        ");
        $query->bindParam(':user_id', $user_id);
        $query->bindParam(':voiture_id', $voiture_id);
        $query->bindParam(':date_debut', $date_debut);
        $query->bindParam(':date_fin', $date_fin);
        $query->bindParam(':prix_total', $prix_total);
        $query->bindParam(':statut', $statut);
        $query->bindParam(':lieuPriseEnCharge', $lieuPriseEnCharge);
        $query->bindParam(':lieuRetour', $lieuRetour);
        $query->bindParam(':but_location', $but_location);
        $query->execute();
        return $this->Conx_DataBase->lastInsertId();
    }

    public function deleteReservation($id) {
        $query = $this->Conx_DataBase->prepare("DELETE FROM reservations WHERE id = :id");
        $query->bindParam(':id', $id);
        return $query->execute();
    }

    public function updateReservationStatus($id, $statut) {
        $query = $this->Conx_DataBase->prepare("UPDATE reservations SET statut = :statut WHERE id = :id");
        $query->bindParam(':id', $id);
        $query->bindParam(':statut', $statut);
        return $query->execute();
    }

    public function updateReservationDates($id, $date_debut, $date_fin) {
        $query = $this->Conx_DataBase->prepare("UPDATE reservations SET date_debut = :date_debut, date_fin = :date_fin WHERE id = :id");
        $query->bindParam(':id', $id);
        $query->bindParam(':date_debut', $date_debut);
        $query->bindParam(':date_fin', $date_fin);
        return $query->execute();
    }

    // ========== NOUVELLES MÉTHODES POUR RÉSERVATIONS SANS COMPTE ==========

    // Générer un code de réservation unique
    public function generateReservationCode() {
        $timestamp = time();
        $random = substr(strtoupper(md5(uniqid(rand(), true))), 0, 6);
        return "BSM-" . $random;
    }

    // Ajouter une réservation pour guest (crée un user temporaire avec role='guest')
    public function addGuestReservation($nom_prenom, $email, $telephone, $voiture_id, $date_debut, $date_fin, $lieuPriseEnCharge, $lieuRetour, $but_location = null, $prix_total = null) {
        try {
            // Séparer nom et prenom
            $parts = explode(' ', $nom_prenom, 2);
            $prenom = $parts[0];
            $nom = isset($parts[1]) ? $parts[1] : $prenom;
            
            // Créer un user avec role='guest' et password vide
            $userModel = new User();
            $guest_user = $userModel->createGuestUser($nom, $prenom, $email, $telephone);
            
            if (!$guest_user) {
                return ['success' => false, 'error' => 'Failed to create guest user'];
            }
            
            $user_id = $guest_user['id'];
            $code = $this->generateReservationCode();
            $statut = 'en_attente';
            
            $query = $this->Conx_DataBase->prepare("
                INSERT INTO reservations 
                (code_reservation, user_id, voiture_id, date_debut, date_fin, prix_total, statut, lieuPriseEnCharge, lieuRetour, but_location)
                VALUES (:code, :user_id, :voiture_id, :date_debut, :date_fin, :prix_total, :statut, :lieuPriseEnCharge, :lieuRetour, :but_location)
            ");
            
            $query->bindParam(':code', $code);
            $query->bindParam(':user_id', $user_id);
            $query->bindParam(':voiture_id', $voiture_id);
            $query->bindParam(':date_debut', $date_debut);
            $query->bindParam(':date_fin', $date_fin);
            $query->bindParam(':prix_total', $prix_total);
            $query->bindParam(':statut', $statut);
            $query->bindParam(':lieuPriseEnCharge', $lieuPriseEnCharge);
            $query->bindParam(':lieuRetour', $lieuRetour);
            $query->bindParam(':but_location', $but_location);
            
            if ($query->execute()) {
                $reservation_id = $this->Conx_DataBase->lastInsertId();
                
                // Marquer la voiture comme indisponible
                $voitureModel = new Voiture();
                $voitureModel->markAsUnavailable($voiture_id);
                
                return ['success' => true, 'code' => $code, 'id' => $reservation_id, 'user_id' => $user_id];
            }
            return ['success' => false];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // Récupérer une réservation par code
    public function getReservationByCode($code) {
        $query = $this->Conx_DataBase->prepare("
            SELECT r.*, v.modele, v.prix_jour, m.nom as marque, u.nom, u.prenom, u.email, u.telephone
            FROM reservations r
            LEFT JOIN voitures v ON r.voiture_id = v.id
            LEFT JOIN marques m ON v.marque_id = m.id_marque
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.code_reservation = :code
        ");
        $query->bindParam(':code', $code);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Récupérer les réservations par email et téléphone (pour le guest dashboard)
    // Cherche d'abord le user avec email+telephone+role='guest', puis ses réservations
    public function getReservationsByEmailAndPhone($email, $telephone) {
        try {
            // Step 1: Find the guest user by email and phone
            $userQuery = $this->Conx_DataBase->prepare("
                SELECT id FROM users 
                WHERE email = :email AND telephone = :telephone AND role = 'client'
                LIMIT 1
            ");
            $userQuery->bindParam(':email', $email);
            $userQuery->bindParam(':telephone', $telephone);
            $userQuery->execute();
            $user = $userQuery->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return []; // No guest found with this email+phone
            }
            
            // Step 2: Get all reservations for this guest user
            $query = $this->Conx_DataBase->prepare("
                SELECT r.*, v.modele, v.prix_jour, m.nom as marque, u.nom, u.prenom
                FROM reservations r
                LEFT JOIN voitures v ON r.voiture_id = v.id
                LEFT JOIN marques m ON v.marque_id = m.id_marque
                LEFT JOIN users u ON r.user_id = u.id
                WHERE r.user_id = :user_id
                ORDER BY r.created_at DESC
            ");
            $query->bindParam(':user_id', $user['id']);
            $query->execute();
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    // Annuler une réservation par code (pour guests)
    public function cancelReservationByCode($code) {
        $query = $this->Conx_DataBase->prepare("
            UPDATE reservations 
            SET statut = 'annulée'
            WHERE code_reservation = :code AND is_guest = 1
        ");
        $query->bindParam(':code', $code);
        return $query->execute();
    }
}
?>