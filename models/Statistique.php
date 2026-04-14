<?php
require_once __DIR__ . '/../config/Database.php';

class Statistique extends Database
{
    private $Conx_DataBase;
    
    public function __construct()
    {
        $this->Conx_DataBase = $this->connect_Db();
    }

    /**
     * Récupère tous les utilisateurs (clients)
     */
    public function Statistique_utilisateur()
    {
        try {
            $query = $this->Conx_DataBase->prepare("SELECT * FROM users WHERE role = 'client'");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_utilisateur: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère tous les véhicules
     */
    public function Statistique_vehicule()
    {
        try {
            $query = $this->Conx_DataBase->prepare("SELECT * FROM voitures");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_vehicule: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère tous les avis avec les infos client et véhicule
     */
    public function Statistique_avis()
    {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT a.*, 
                       v.marque, 
                       v.modele, 
                       u.nom, 
                       u.prenom,
                       u.email
                FROM avis a 
                JOIN voitures v ON a.voiture_id = v.id 
                JOIN users u ON a.client_id = u.id
                ORDER BY a.created_at DESC
            ");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_avis: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère toutes les réservations
     */
    public function Statistique_reservation()
    {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT r.*, 
                       v.marque, 
                       v.modele,
                       v.prix_jour,
                       u.nom, 
                       u.prenom,
                       u.email,
                       u.telephone
                FROM reservations r
                JOIN voitures v ON r.voiture_id = v.id 
                JOIN users u ON r.user_id = u.id
                ORDER BY r.date_debut DESC
            ");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_reservation: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les réservations confirmées
     */
    public function Statistique_reservation_Confirmee()
    {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT r.*, 
                       v.marque, 
                       v.modele,
                       v.prix_jour,
                       u.nom, 
                       u.prenom,
                       u.email
                FROM reservations r
                JOIN voitures v ON r.voiture_id = v.id 
                JOIN users u ON r.user_id = u.id 
                WHERE r.statut = 'confirmee'
                ORDER BY r.date_debut DESC
            ");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_reservation_Confirmee: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les réservations en attente
     */
    public function Statistique_reservation_en_cours()
    {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT r.*, 
                       v.marque, 
                       v.modele,
                       v.prix_jour,
                       u.nom, 
                       u.prenom,
                       u.email
                FROM reservations r
                JOIN voitures v ON r.voiture_id = v.id 
                JOIN users u ON r.user_id = u.id 
                WHERE r.statut = 'en_attente'
                ORDER BY r.date_debut DESC
            ");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_reservation_en_cours: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les réservations annulées
     */
    public function Statistique_reservation_annuler()
    {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT r.*, 
                       v.marque, 
                       v.modele,
                       v.prix_jour,
                       u.nom, 
                       u.prenom,
                       u.email
                FROM reservations r
                JOIN voitures v ON r.voiture_id = v.id 
                JOIN users u ON r.user_id = u.id 
                WHERE r.statut = 'annulee'
                ORDER BY r.date_debut DESC
            ");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_reservation_annuler: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les réservations terminées
     */
    public function Statistique_reservation_terminee()
    {
        try {
            $query = $this->Conx_DataBase->prepare("
                SELECT r.*, 
                       v.marque, 
                       v.modele,
                       v.prix_jour,
                       u.nom, 
                       u.prenom,
                       u.email
                FROM reservations r
                JOIN voitures v ON r.voiture_id = v.id 
                JOIN users u ON r.user_id = u.id 
                WHERE r.statut = 'terminee'
                ORDER BY r.date_debut DESC
            ");
            $query->execute();
            return $query->fetchAll();
        } catch (PDOException $e) {
            error_log("Erreur Statistique_reservation_terminee: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère les statistiques pour le dashboard
     */
    public function getDashboardStats()
    {
        try {
            $stats = [
                'total_clients' => 0,
                'total_voitures' => 0,
                'total_reservations' => 0,
                'reservations_confirmees' => 0,
                'reservations_annulees' => 0,
                'reservations_attente' => 0,
                'total_avis' => 0
            ];

            // Compter les clients
            $query = $this->Conx_DataBase->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'client'");
            $query->execute();
            $stats['total_clients'] = $query->fetch()['total'];

            // Compter les voitures
            $query = $this->Conx_DataBase->prepare("SELECT COUNT(*) as total FROM voitures");
            $query->execute();
            $stats['total_voitures'] = $query->fetch()['total'];

            // Compter les réservations par statut
            $query = $this->Conx_DataBase->prepare("
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN statut = 'confirmee' THEN 1 ELSE 0 END) as confirmees,
                    SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as attente,
                    SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as annulees
                FROM reservations
            ");
            $query->execute();
            $result = $query->fetch();
            
            $stats['total_reservations'] = $result['total'] ?? 0;
            $stats['reservations_confirmees'] = $result['confirmees'] ?? 0;
            $stats['reservations_attente'] = $result['attente'] ?? 0;
            $stats['reservations_annulees'] = $result['annulees'] ?? 0;

            // Compter les avis
            $query = $this->Conx_DataBase->prepare("SELECT COUNT(*) as total FROM avis");
            $query->execute();
            $stats['total_avis'] = $query->fetch()['total'];

            return $stats;

        } catch (PDOException $e) {
            error_log("Erreur getDashboardStats: " . $e->getMessage());
            return [];
        }
    }
}
?>
