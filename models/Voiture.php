<?php
require_once dirname(__DIR__) . '/config/Database.php';
require_once 'ImageVoiture.php';

class Voiture {
    private $db;
    private $table = 'voitures';

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect_Db();
    }

    public function getAllVoitures() {
        $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom 
                                     FROM {$this->table} v
                                     LEFT JOIN categories c ON v.categorie_id = c.id_category
                                     LEFT JOIN marques m ON v.marque_id = m.id_marque");
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVoituresActives() {
        $query = $this->db->prepare("SELECT 
                                     v.*, 
                                     c.category_name, 
                                     m.nom,
                                     m.logo as marque_logo,
                                     vi.image_path as image_principale,
                                     (SELECT COUNT(*) FROM vehicule_images WHERE voiture_id = v.id) as images_count
                                     FROM {$this->table} v
                                     LEFT JOIN categories c ON v.categorie_id = c.id_category
                                     LEFT JOIN marques m ON v.marque_id = m.id_marque
                                     LEFT JOIN vehicule_images vi ON v.id = vi.voiture_id AND vi.is_primary = 1
                                     WHERE v.status = 'active' OR v.disponible = 1
                                     GROUP BY v.id
                                     ORDER BY v.modele ASC");
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVoitureById($id) {
        $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom
                                     FROM {$this->table} v
                                     LEFT JOIN categories c ON v.categorie_id = c.id_category
                                     LEFT JOIN marques m ON v.marque_id = m.id_marque
                                     WHERE v.id = :id");
        $query->bindParam(':id', $id);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    public function getVoituresByCategory($category_id) {
        $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom,
                                     m.logo as marque_logo,
                                     vi.image_path as image_principale,
                                     (SELECT COUNT(*) FROM vehicule_images WHERE voiture_id = v.id) as images_count
                                     FROM {$this->table} v
                                     LEFT JOIN categories c ON v.categorie_id = c.id_category
                                     LEFT JOIN marques m ON v.marque_id = m.id_marque
                                     LEFT JOIN vehicule_images vi ON v.id = vi.voiture_id AND vi.is_primary = 1
                                     WHERE v.categorie_id = :category_id
                                     GROUP BY v.id");
        $query->bindParam(':category_id', $category_id);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVoituresByMarque($marque_id) {
        $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom,
                                     m.logo as marque_logo,
                                     vi.image_path as image_principale,
                                     (SELECT COUNT(*) FROM vehicule_images WHERE voiture_id = v.id) as images_count
                                     FROM {$this->table} v
                                     LEFT JOIN categories c ON v.categorie_id = c.id_category
                                     LEFT JOIN marques m ON v.marque_id = m.id_marque
                                     LEFT JOIN vehicule_images vi ON v.id = vi.voiture_id AND vi.is_primary = 1
                                     WHERE v.marque_id = :marque_id
                                     GROUP BY v.id");
        $query->bindParam(':marque_id', $marque_id);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addVoiture($marque_id, $categorie_id, $modele, $prix_jour, $description, 
                               $disponible, $status, $kilometrage, $transmission, $couleur, 
                               $carburant, $places, $caution, $admin_id = null) {
        $query = $this->db->prepare("INSERT INTO {$this->table} 
            (marque_id, categorie_id, modele, prix_jour, description, disponible, status, kilometrage, transmission, couleur, carburant, places, caution, admin_id)
            VALUES (:marque_id, :categorie_id, :modele, :prix_jour, :description, :disponible, :status, :kilometrage, :transmission, :couleur, :carburant, :places, :caution, :admin_id)");

        $query->bindParam(':marque_id', $marque_id);
        $query->bindParam(':categorie_id', $categorie_id);
        $query->bindParam(':modele', $modele);
        $query->bindParam(':prix_jour', $prix_jour);
        $query->bindParam(':description', $description);
        $query->bindParam(':disponible', $disponible);
        $query->bindParam(':status', $status);
        $query->bindParam(':kilometrage', $kilometrage);
        $query->bindParam(':transmission', $transmission);
        $query->bindParam(':couleur', $couleur);
        $query->bindParam(':carburant', $carburant);
        $query->bindParam(':places', $places);
        $query->bindParam(':caution', $caution);
        $query->bindParam(':admin_id', $admin_id);

        return $query->execute();
    }

    // Get last insert ID
    public function getLastInsertId() {
        return $this->db->lastInsertId();
    }

    public function updateVoiture($id, $marque_id, $categorie_id, $modele, $prix_jour, $description, 
                                  $disponible, $status, $kilometrage, $transmission, $couleur, 
                                  $carburant, $places, $caution) {
        $query = $this->db->prepare("UPDATE {$this->table} SET 
            marque_id = :marque_id, 
            categorie_id = :categorie_id, 
            modele = :modele, 
            prix_jour = :prix_jour,
            description = :description,
            disponible = :disponible,
            status = :status,
            kilometrage = :kilometrage,
            transmission = :transmission,
            couleur = :couleur,
            carburant = :carburant,
            places = :places,
            caution = :caution
            WHERE id = :id");

        $query->bindParam(':id', $id);
        $query->bindParam(':marque_id', $marque_id);
        $query->bindParam(':categorie_id', $categorie_id);
        $query->bindParam(':modele', $modele);
        $query->bindParam(':prix_jour', $prix_jour);
        $query->bindParam(':description', $description);
        $query->bindParam(':disponible', $disponible);
        $query->bindParam(':status', $status);
        $query->bindParam(':kilometrage', $kilometrage);
        $query->bindParam(':transmission', $transmission);
        $query->bindParam(':couleur', $couleur);
        $query->bindParam(':carburant', $carburant);
        $query->bindParam(':places', $places);
        $query->bindParam(':caution', $caution);

        return $query->execute();
    }

    public function deleteVoiture($id) {
        $query = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        $query->bindParam(':id', $id);
        return $query->execute();
    }

    // Récupérer une voiture avec ses images
    public function getVoitureWithImages($id) {
        $voiture = $this->getVoitureById($id);
        if ($voiture) {
            $imageModel = new ImageVoiture();
            $voiture['images'] = $imageModel->getImagesForVoitureWithPrimaryFirst($id);
        }
        return $voiture;
    }
    // Filtrer les voitures par carburant
public function getVoituresByCarburant($carburant) {
    $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom 
                                 FROM {$this->table} v
                                 LEFT JOIN categories c ON v.categorie_id = c.id_category
                                 LEFT JOIN marques m ON v.marque_id = m.id_marque
                                 WHERE v.carburant = :carburant
                                 ORDER BY v.modele ASC");
    $query->bindParam(':carburant', $carburant);
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

// Filtrer les voitures par transmission
public function getVoituresByTransmission($transmission) {
    $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom 
                                 FROM {$this->table} v
                                 LEFT JOIN categories c ON v.categorie_id = c.id_category
                                 LEFT JOIN marques m ON v.marque_id = m.id_marque
                                 WHERE v.transmission = :transmission
                                 ORDER BY v.modele ASC");
    $query->bindParam(':transmission', $transmission);
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

// Filtrer les voitures par plage de prix
public function getVoituresByPriceRange($min_price, $max_price) {
    $query = $this->db->prepare("SELECT v.*, c.category_name, m.nom 
                                 FROM {$this->table} v
                                 LEFT JOIN categories c ON v.categorie_id = c.id_category
                                 LEFT JOIN marques m ON v.marque_id = m.id_marque
                                 WHERE v.prix_jour BETWEEN :min_price AND :max_price
                                 ORDER BY v.prix_jour ASC");
    $query->bindParam(':min_price', $min_price);
    $query->bindParam(':max_price', $max_price);
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

// Filtre avancé avec plusieurs critères
public function getVoituresAdvanced($filters) {
    $sql = "SELECT v.*, c.category_name, m.nom 
            FROM {$this->table} v
            LEFT JOIN categories c ON v.categorie_id = c.id_category
            LEFT JOIN marques m ON v.marque_id = m.id_marque
            WHERE 1=1";
    
    $params = [];
    
    if (isset($filters['marque_id'])) {
        $sql .= " AND v.marque_id = :marque_id";
        $params[':marque_id'] = $filters['marque_id'];
    }
    
    if (isset($filters['categorie_id'])) {
        $sql .= " AND v.categorie_id = :categorie_id";
        $params[':categorie_id'] = $filters['categorie_id'];
    }
    
    if (isset($filters['carburant'])) {
        $sql .= " AND v.carburant = :carburant";
        $params[':carburant'] = $filters['carburant'];
    }
    
    if (isset($filters['transmission'])) {
        $sql .= " AND v.transmission = :transmission";
        $params[':transmission'] = $filters['transmission'];
    }
    
    if (isset($filters['min_price']) || isset($filters['max_price'])) {
        $min = $filters['min_price'] ?? 0;
        $max = $filters['max_price'] ?? 10000;
        $sql .= " AND v.prix_jour BETWEEN :min_price AND :max_price";
        $params[':min_price'] = $min;
        $params[':max_price'] = $max;
    }
    
    if (isset($filters['places'])) {
        $sql .= " AND v.places = :places";
        $params[':places'] = $filters['places'];
    }
    
    if (isset($filters['disponible'])) {
        $sql .= " AND v.disponible = :disponible";
        $params[':disponible'] = $filters['disponible'];
    }
    
    $sql .= " ORDER BY v.modele ASC";
    
    $query = $this->db->prepare($sql);
    foreach ($params as $key => $value) {
        $query->bindValue($key, $value);
    }
    $query->execute();
    return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer l'image principale d'une voiture
    public function getImagePrincipale($voiture_id) {
        $query = $this->db->prepare("SELECT * FROM vehicule_images 
                                     WHERE voiture_id = :voiture_id 
                                     AND is_primary = 1 
                                     LIMIT 1");
        $query->bindParam(':voiture_id', $voiture_id);
        $query->execute();
        
        $image = $query->fetch(PDO::FETCH_ASSOC);
        
        // Si pas d'image principale, prendre la première image
        if (!$image) {
            $query = $this->db->prepare("SELECT * FROM vehicule_images 
                                         WHERE voiture_id = :voiture_id 
                                         ORDER BY sort_order ASC 
                                         LIMIT 1");
            $query->bindParam(':voiture_id', $voiture_id);
            $query->execute();
            $image = $query->fetch(PDO::FETCH_ASSOC);
        }
        
        return $image;
    }

    // Pour ajouter une image à une voiture
    public function AjouterImageVoiture($voiture_id, $image_path, $is_primary, $sort_order){
        $query = $this->db->prepare("INSERT INTO vehicule_images(voiture_id, image_path, is_primary, sort_order) VALUES(:voiture_id, :image_path, :is_primary, :sort_order)");
        $query->bindParam(":voiture_id", $voiture_id);
        $query->bindParam(":image_path", $image_path);
        $query->bindParam(":is_primary", $is_primary);
        $query->bindParam(":sort_order", $sort_order);
        return $query->execute();
    }

    // Pagination methods
    private $linesPerPage = 10;

    public function getLinesParPage() {
        return $this->linesPerPage;
    }

    // Compter le nombre total de voitures
    public function Nbr_Voiture() {
        $query = $this->db->prepare("SELECT COUNT(*) as count FROM {$this->table}");
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    // Récupérer les voitures avec pagination
    public function getVoitures($page = 1) {
        $page = max(1, (int)$page);
        $offset = ($page - 1) * $this->linesPerPage;
        
        $query = $this->db->prepare("
            SELECT 
                v.*,
                c.category_name,
                m.nom as marque,
                m.logo as marque_logo,
                vi.image_path as image_principale,
                (SELECT COUNT(*) FROM vehicule_images WHERE voiture_id = v.id) as images_count
            FROM {$this->table} v
            LEFT JOIN categories c ON v.categorie_id = c.id_category
            LEFT JOIN marques m ON v.marque_id = m.id_marque
            LEFT JOIN vehicule_images vi ON v.id = vi.voiture_id AND vi.is_primary = 1
            GROUP BY v.id
            ORDER BY v.id DESC
            LIMIT :limit OFFSET :offset
        ");
        $query->bindParam(':limit', $this->linesPerPage, PDO::PARAM_INT);
        $query->bindParam(':offset', $offset, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
    /**
     * Vérifier si une voiture est disponible pour la réservation
     */
    public function isAvailableForDates($voiture_id, $date_debut, $date_fin) {
        try {
            // Vérifier seulement le statut "disponible" = 1
            $query = $this->db->prepare("
                SELECT disponible FROM voitures WHERE id = :voiture_id
            ");
            $query->bindParam(':voiture_id', $voiture_id);
            $query->execute();
            $result = $query->fetch(PDO::FETCH_ASSOC);
            
            if (!$result) return false; // voiture n'existe pas
            
            return $result['disponible'] == 1; // true if disponible
        } catch (PDOException $e) {
            return false; // assume unavailable if error
        }
    }

    /**
     * Marquer une voiture comme indisponible
     */
    public function markAsUnavailable($voiture_id) {
        try {
            $query = $this->db->prepare("
                UPDATE voitures SET disponible = 0 WHERE id = :voiture_id
            ");
            $query->bindParam(':voiture_id', $voiture_id);
            return $query->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Marquer une voiture comme disponible (par l'admin après retour)
     */
    public function markAsAvailable($voiture_id) {
        try {
            $query = $this->db->prepare("
                UPDATE voitures SET disponible = 1 WHERE id = :voiture_id
            ");
            $query->bindParam(':voiture_id', $voiture_id);
            return $query->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    // ========== WRAPPER METHODS FOR CONTROLLER COMPATIBILITY ==========
    // These methods provide snake_case aliases that match controller signatures

    public function Ajouter_Voiture($modele, $marque_id, $prixJournalier, $transmission, 
                                   $couleur, $kilometrage, $disponible, 
                                   $category, $description, $admin_id, 
                                   $carburant = 'essence', $places = 5, $caution = 0, $status = 'active') {
        // Add the vehicle without images (images are handled separately in controller)
        $result = $this->addVoiture($marque_id, $category, $modele, $prixJournalier, $description, 
                                   $disponible, $status, $kilometrage, $transmission, $couleur, 
                                   $carburant, $places, $caution, $admin_id);
        return $result;
    }

    public function Modifier_Voiture($id, $modele, $marque_id, $prixJournalier, $transmission, 
                                    $couleur, $kilometrage, $disponible, $categorie_id, 
                                    $description, $status, $carburant = 'essence', $places = 5, $caution = 0) {
        return $this->updateVoiture($id, $marque_id, $categorie_id, $modele, $prixJournalier, 
                                   $description, $disponible, $status, $kilometrage, 
                                   $transmission, $couleur, $carburant, $places, $caution);
    }

    public function Delete_Voiture($id) {
        return $this->deleteVoiture($id);
    }

    public function ajouterImage($voiture_id, $imagePath, $is_primary = 0) {
        return $this->AjouterImageVoiture($voiture_id, $imagePath, $is_primary, 0);
    }

    public function supprimerImage($image_id) {
        // This needs access to ImageVoiture model
        $imageModel = new ImageVoiture();
        return $imageModel->SupprimerImageVoiture($image_id);
    }

    public function getImageById($image_id) {
        $imageModel = new ImageVoiture();
        return $imageModel->getImageById($image_id);
    }

    public function definirImagePrincipale($voiture_id, $image_id) {
        $imageModel = new ImageVoiture();
        $image = $imageModel->getImageById($image_id);
        if ($image && $image['voiture_id'] == $voiture_id) {
            // Remove primary flag from all other images
            $allImages = $imageModel->getImagesByVoitures($voiture_id);
            foreach ($allImages as $img) {
                $imageModel->ModifierImageVoiture($img['id'], $voiture_id, $img['image_path'], 
                                                 ($img['id'] == $image_id ? 1 : 0), $img['sort_order']);
            }
            return true;
        }
        return false;
    }
}
?>