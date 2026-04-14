<?php
require_once __DIR__ . "/../models/Reservation.php";
require_once __DIR__ . "/../models/Voiture.php";
require_once __DIR__ . "/../models/User.php";

class ReservationController {
    private $reservationModel;
    private $voitureModel;
    private $userModel;

    public function __construct() {
        $this->reservationModel = new Reservation();
        $this->voitureModel = new Voiture();
        $this->userModel = new User();
    }

    // ==================== AFFICHAGES ====================

    // Afficher toutes les réservations (Admin)
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }

        // Vérifier si l'utilisateur est admin
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            $_SESSION["error"] = "Accès non autorisé";
            header("Location: ../../index.php");
            exit;
        }

        $reservations = $this->reservationModel->getAllReservations();
        require_once "../views/admin/reservations/index.php";
    }

    // Afficher les réservations d'un utilisateur
    public function mesReservations() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }

        if (!isset($_SESSION['user_id'])) {
            $_SESSION["error"] = "Veuillez vous connecter";
            header("Location: ../../auth/login.php");
            exit;
        }

        $reservations = $this->reservationModel->getUserReservations($_SESSION['user_id']);
        require_once "../views/reservations/mes_reservations.php";
    }

    // Afficher les détails d'une réservation
    public function show($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de réservation invalide";
            header("Location: index.php");
            exit;
        }

        $reservation = $this->reservationModel->getReservationById($id);

        if (!$reservation) {
            $_SESSION["error"] = "Réservation introuvable";
            header("Location: index.php");
            exit;
        }

        // Vérifier l'autorisation (admin ou propriétaire)
        if ($_SESSION['role'] !== 'admin' && $reservation['user_id'] != $_SESSION['user_id']) {
            $_SESSION["error"] = "Accès non autorisé";
            header("Location: ../../index.php");
            exit;
        }

        // Récupérer les détails supplémentaires
        $voiture = $this->voitureModel->getVoitureById($reservation['voiture_id']);
        $user = $this->userModel->getUserById($reservation['user_id']);

        require_once "../views/reservations/show.php";
    }

    // Formulaire de réservation
    public function create($voiture_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }

        if (!isset($_SESSION['user_id'])) {
            $_SESSION["error"] = "Veuillez vous connecter pour réserver";
            header("Location: ../../auth/login.php");
            exit;
        }

        $voiture_id = filter_var($voiture_id, FILTER_VALIDATE_INT);
        if (!$voiture_id || $voiture_id <= 0) {
            $_SESSION["error"] = "Voiture invalide";
            header("Location: ../../voitures/index.php");
            exit;
        }

        $voiture = $this->voitureModel->getVoitureById($voiture_id);
        if (!$voiture) {
            $_SESSION["error"] = "Voiture introuvable";
            header("Location: ../../voitures/index.php");
            exit;
        }

        require_once "../views/reservations/form.php";
    }

    // ==================== CRUD PRINCIPAL ====================

    // Ajouter une réservation
    public function ajouter() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: ../../index.php");
            exit;
        }

        if (!isset($_SESSION['user_id'])) {
            $_SESSION["error"] = "Veuillez vous connecter pour réserver";
            header("Location: ../../auth/login.php");
            exit;
        }

        $errors = $this->validateReservationData($_POST);

        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
            header("Location: ../reserver.php?id=" . ($_POST['voiture_id'] ?? 0));
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $voiture_id = filter_var($_POST['voiture_id'], FILTER_VALIDATE_INT);
        $date_debut = $_POST['date_debut'];
        $date_fin = $_POST['date_fin'];
        $lieuPriseEnCharge = trim(htmlspecialchars($_POST['lieuPriseEnCharge'] ?? ''));
        $lieuRetour = trim(htmlspecialchars($_POST['lieuRetour'] ?? ''));
        $but_location = trim(htmlspecialchars($_POST['but_location'] ?? ''));

        // Vérifier la disponibilité
        if (!$this->checkDisponibility($voiture_id, $date_debut, $date_fin)) {
            $_SESSION["error"] = "Cette voiture n'est pas disponible pour les dates sélectionnées";
            header("Location: ../reserver.php?id=" . $voiture_id);
            exit;
        }

        // Calculer le prix total
        $voiture = $this->voitureModel->getVoitureById($voiture_id);
        $date_debut_obj = new DateTime($date_debut);
        $date_fin_obj = new DateTime($date_fin);
        $interval = $date_debut_obj->diff($date_fin_obj);
        $nb_jours = $interval->days;
        $prix_total = $voiture['prix_jour'] * $nb_jours;

        $result = $this->reservationModel->addReservation(
            $user_id, $voiture_id, $date_debut, $date_fin, 
            $lieuPriseEnCharge, $lieuRetour, 'en_attente', 
            $prix_total, $but_location
        );

        if ($result) {
            $_SESSION["success"] = "Réservation effectuée avec succès !";
            header("Location: ../mes_reservations.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de la réservation";
            header("Location: ../reserver.php?id=" . $voiture_id);
            exit;
        }
    }

    // Modifier le statut d'une réservation (Admin)
    public function modifierStatut($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }

        // Vérifier si l'utilisateur est admin
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            $_SESSION["error"] = "Accès non autorisé";
            header("Location: ../../index.php");
            exit;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de réservation invalide";
            header("Location: index.php");
            exit;
        }

        $statut = $_POST['statut'] ?? '';
        $allowedStatus = ['en_attente', 'confirmee', 'annulee', 'terminee'];

        if (!in_array($statut, $allowedStatus)) {
            $_SESSION["error"] = "Statut invalide";
            header("Location: index.php");
            exit;
        }

        $result = $this->reservationModel->updateReservationStatus($id, $statut);

        if ($result) {
            $_SESSION["success"] = "Statut de la réservation mis à jour";
        } else {
            $_SESSION["error"] = "Erreur lors de la mise à jour";
        }

        header("Location: index.php");
        exit;
    }

    // Annuler une réservation (par l'utilisateur ou admin)
    public function annuler($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }

        if (!isset($_SESSION['user_id'])) {
            $_SESSION["error"] = "Veuillez vous connecter";
            header("Location: ../../auth/login.php");
            exit;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de réservation invalide";
            header("Location: index.php");
            exit;
        }

        $reservation = $this->reservationModel->getReservationById($id);
        if (!$reservation) {
            $_SESSION["error"] = "Réservation introuvable";
            header("Location: index.php");
            exit;
        }

        // Vérifier l'autorisation (admin ou propriétaire)
        if ($_SESSION['role'] !== 'admin' && $reservation['user_id'] != $_SESSION['user_id']) {
            $_SESSION["error"] = "Accès non autorisé";
            header("Location: ../../index.php");
            exit;
        }

        // Vérifier que la réservation n'est pas déjà terminée ou annulée
        if ($reservation['statut'] === 'terminee') {
            $_SESSION["error"] = "Impossible d'annuler une réservation terminée";
            header("Location: mes_reservations.php");
            exit;
        }

        if ($reservation['statut'] === 'annulee') {
            $_SESSION["error"] = "Cette réservation est déjà annulée";
            header("Location: mes_reservations.php");
            exit;
        }

        $result = $this->reservationModel->updateReservationStatus($id, 'annulee');

        if ($result) {
            $_SESSION["success"] = "Réservation annulée avec succès";
        } else {
            $_SESSION["error"] = "Erreur lors de l'annulation";
        }

        if ($_SESSION['role'] === 'admin') {
            header("Location: index.php");
        } else {
            header("Location: mes_reservations.php");
        }
        exit;
    }

    // Supprimer une réservation (Admin uniquement)
    public function supprimer($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }

        // Vérifier si l'utilisateur est admin
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            $_SESSION["error"] = "Accès non autorisé";
            header("Location: ../../index.php");
            exit;
        }

        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de réservation invalide";
            header("Location: index.php");
            exit;
        }

        $result = $this->reservationModel->deleteReservation($id);

        if ($result) {
            $_SESSION["success"] = "Réservation supprimée avec succès";
        } else {
            $_SESSION["error"] = "Erreur lors de la suppression";
        }

        header("Location: index.php");
        exit;
    }

    // ==================== UTILITAIRES ====================

    // Vérifier la disponibilité d'une voiture
    private function checkDisponibility($voiture_id, $date_debut, $date_fin) {
        $reservations = $this->reservationModel->getAllReservations();
        
        foreach ($reservations as $reservation) {
            if ($reservation['voiture_id'] == $voiture_id && $reservation['statut'] !== 'annulee') {
                $res_debut = new DateTime($reservation['date_debut']);
                $res_fin = new DateTime($reservation['date_fin']);
                $demande_debut = new DateTime($date_debut);
                $demande_fin = new DateTime($date_fin);
                
                // Vérifier si les périodes se chevauchent
                if (($demande_debut >= $res_debut && $demande_debut < $res_fin) ||
                    ($demande_fin > $res_debut && $demande_fin <= $res_fin) ||
                    ($demande_debut <= $res_debut && $demande_fin >= $res_fin)) {
                    return false;
                }
            }
        }
        return true;
    }

    // Validation des données de réservation
    private function validateReservationData($data) {
        $errors = [];

        $voiture_id = filter_var($data['voiture_id'] ?? 0, FILTER_VALIDATE_INT);
        $date_debut = $data['date_debut'] ?? '';
        $date_fin = $data['date_fin'] ?? '';

        if (!$voiture_id || $voiture_id <= 0) {
            $errors[] = "Voiture non spécifiée";
        }

        if (empty($date_debut)) {
            $errors[] = "La date de début est requise";
        }

        if (empty($date_fin)) {
            $errors[] = "La date de fin est requise";
        }

        if (!empty($date_debut) && !empty($date_fin)) {
            $date_debut_obj = new DateTime($date_debut);
            $date_fin_obj = new DateTime($date_fin);
            $aujourdhui = new DateTime();

            if ($date_debut_obj < $aujourdhui) {
                $errors[] = "La date de début ne peut pas être dans le passé";
            }

            if ($date_fin_obj <= $date_debut_obj) {
                $errors[] = "La date de fin doit être après la date de début";
            }

            // Vérifier la durée maximale (30 jours par exemple)
            $interval = $date_debut_obj->diff($date_fin_obj);
            if ($interval->days > 30) {
                $errors[] = "La durée de location ne peut pas dépasser 30 jours";
            }
        }

        return $errors;
    }

    // Obtenir le libellé du statut
    public function getStatutLabel($statut) {
        $labels = [
            'en_attente' => 'En attente',
            'confirmee' => 'Confirmée',
            'annulee' => 'Annulée',
            'terminee' => 'Terminée'
        ];
        return $labels[$statut] ?? $statut;
    }

    // Obtenir la classe CSS pour le statut
    public function getStatutClass($statut) {
        $classes = [
            'en_attente' => 'badge-warning',
            'confirmee' => 'badge-success',
            'annulee' => 'badge-danger',
            'terminee' => 'badge-info'
        ];
        return $classes[$statut] ?? 'badge-secondary';
    }
}
?>
