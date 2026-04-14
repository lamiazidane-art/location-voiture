<?php
// Controllers/voitures.php
session_start();
require_once __DIR__ . '/../models/Voiture.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Marque.php';

class VoituresController {
    
    private $voitureModel;
    private $categoryModel;
    private $marqueModel;
    
    public function __construct() {
        $this->voitureModel = new Voiture();
        $this->categoryModel = new Category();
        $this->marqueModel = new Marque();
    }
    
    /**
     * AJOUTER UNE VOITURE AVEC IMAGES MULTIPLES
     */
    public function add() {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            $this->redirectWithError("Méthode non autorisée", "../views/admin/voitures/index.php");
            return;
        }
        
        // Récupération des données
        $modele = trim($_POST['modele'] ?? '');
        $marque_id = intval($_POST['marque_id'] ?? 0);
        $prixJournalier = floatval($_POST['prix_jour'] ?? 0);
        $transmission = $_POST['transmission'] ?? '';
        $couleur = trim($_POST['couleur'] ?? '');
        $kilometrage = intval($_POST['kilometrage'] ?? 0);
        $category = intval($_POST['categorie_id'] ?? 0);
        $disponible = isset($_POST['disponible']) ? 1 : 0;
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $carburant = trim($_POST['carburant'] ?? 'essence');
        $places = intval($_POST['places'] ?? 5);
        $caution = floatval($_POST['caution'] ?? 0);
        $admin_id = $_SESSION['user_id'] ?? null;
        
        // Validation des champs requis
        if (empty($modele) || $marque_id <= 0 || $prixJournalier <= 0 || $category <= 0) {
            $this->redirectWithError("Veuillez remplir tous les champs obligatoires correctement", "../views/admin/voitures/index.php?action=ajouter");
            return;
        }
        if (!$this->marqueModel->getMarqueId($marque_id)) {
            $this->redirectWithError("Marque invalide, veuillez en selectionner une", "../views/admin/voitures/index.php?action=ajouter");
            return;
        }
        if (!$this->categoryModel->getCategoryId($category)) {
            $this->redirectWithError("Catégorie invalide, veuillez en selectionner une", "../views/admin/voitures/index.php?action=ajouter");
            return;
        }
        
        // Gestion des images multiples
        $images = $this->handleMultipleImagesUpload($_FILES['images'] ?? null);
        
        if (empty($images)) {
            $this->redirectWithError("Veuillez ajouter au moins une image (JPG, PNG, GIF - max 2MB)", "../views/admin/voitures/index.php?action=ajouter");
            return;
        }
        
        // Ajouter d'abord la voiture sans les images
        $result = $this->voitureModel->Ajouter_Voiture(
            $modele, $marque_id, $prixJournalier, $transmission, 
            $couleur, $kilometrage, $disponible, 
            $category, $description, $admin_id, 
            $carburant, $places, $caution, $status
        );
        
        if ($result) {
            // Récupérer l'ID de la voiture créée
            $voiture_id = $this->voitureModel->getLastInsertId();
            
            // Ajouter les images avec l'ID de la voiture
            $this->addImagesToVoiture($voiture_id, $images);
            
            $this->redirectWithSuccess("Voiture ajoutée avec succès", "../views/admin/voitures/index.php");
        } else {
            $this->redirectWithError("Erreur lors de l'ajout de la voiture", "../views/admin/voitures/index.php?action=ajouter");
        }
    }
    
    /**
     * MODIFIER UNE VOITURE
     */
    public function update() {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            $this->redirectWithError("Méthode non autorisée", "../views/admin/voitures/index.php");
            return;
        }
        
        $id = intval($_POST['id'] ?? 0);
        
        if (!$id) {
            $this->redirectWithError("ID de voiture manquant", "../views/admin/voitures/index.php");
            return;
        }
        
        $modele = trim($_POST['modele'] ?? '');
        $marque_id = intval($_POST['marque_id'] ?? 0);
        $prixJournalier = floatval($_POST['prix_jour'] ?? 0);
        $transmission = $_POST['transmission'] ?? '';
        $couleur = trim($_POST['couleur'] ?? '');
        $kilometrage = intval($_POST['kilometrage'] ?? 0);
        $category = intval($_POST['categorie_id'] ?? 0);
        $disponible = isset($_POST['disponible']) ? 1 : 0;
        $status = $_POST['status'] ?? 'active';
        $description = trim($_POST['description'] ?? '');
        $carburant = trim($_POST['carburant'] ?? 'essence');
        $places = intval($_POST['places'] ?? 5);
        $caution = floatval($_POST['caution'] ?? 0);
        
        // Validation
        if (empty($modele) || $marque_id <= 0 || $prixJournalier <= 0 || $category <= 0) {
            $this->redirectWithError("Veuillez remplir tous les champs obligatoires correctement", "../views/admin/voitures/index.php?edit=$id");
            return;
        }
        if (!$this->marqueModel->getMarqueId($marque_id)) {
            $this->redirectWithError("Marque invalide, veuillez en selectionner une", "../views/admin/voitures/index.php?edit=$id");
            return;
        }
        if (!$this->categoryModel->getCategoryId($category)) {
            $this->redirectWithError("Catégorie invalide, veuillez en selectionner une", "../views/admin/voitures/index.php?edit=$id");
            return;
        }
        
        $result = $this->voitureModel->Modifier_Voiture(
            $id, $modele, $marque_id, $prixJournalier, $transmission, 
            $couleur, $kilometrage, $disponible, $category, 
            $description, $status, $carburant, $places, $caution
        );
        
        if ($result) {
            // Gérer les nouvelles images si présentes
            if (!empty($_FILES['images']['name'][0])) {
                $this->handleNewImages($id, $_FILES['images']);
            }
            
            // Gérer la suppression d'images
            if (!empty($_POST['delete_images'])) {
                $this->handleDeleteImages($_POST['delete_images']);
            }
            
            // Gérer l'image principale
            if (!empty($_POST['primary_image'])) {
                $this->voitureModel->definirImagePrincipale($id, intval($_POST['primary_image']));
            }
            
            $this->redirectWithSuccess("Voiture modifiée avec succès", "../views/admin/voitures/index.php");
        } else {
            $this->redirectWithError("Erreur lors de la modification", "../views/admin/voitures/index.php?edit=$id");
        }
    }
    
    /**
     * SUPPRIMER UNE VOITURE
     */
    public function delete() {
        error_log("DELETE CALLED - GET: " . print_r($_GET, true));
        error_log("DELETE CALLED - POST: " . print_r($_POST, true));
        
        $id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
        
        error_log("DELETE CALLED - ID: " . $id);
        
        if (!$id) {
            $this->redirectWithError("ID de voiture manquant", "../views/admin/voitures/index.php");
            return;
        }
        
        $result = $this->voitureModel->Delete_Voiture($id);
        
        if ($result) {
            $this->redirectWithSuccess("Voiture supprimée avec succès", "../views/admin/voitures/index.php");
        } else {
            $this->redirectWithError("Erreur lors de la suppression", "../views/admin/voitures/index.php");
        }
    }
    
    /**
     * RÉCUPÉRER UNE VOITURE POUR MODIFICATION (JSON)
     */
    public function get() {
        if (!isset($_GET['id'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'ID manquant']);
            return;
        }
        
        $id = intval($_GET['id']);
        $voiture = $this->voitureModel->getVoitureById($id);
        
        header('Content-Type: application/json');
        if ($voiture) {
            echo json_encode(['success' => true, 'voiture' => $voiture]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Voiture non trouvée']);
        }
    }
    
    /**
     * GESTION DES IMAGES MULTIPLES
     */
    private function handleMultipleImagesUpload($files) {
        $uploadedImages = [];
        
        if (!$files || empty($files['name'][0])) {
            return $uploadedImages;
        }
        
        $uploadDir = dirname(__DIR__) . '/assets/uploads/voitures/';
        
        // Créer le dossier s'il n'existe pas
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        $fileCount = count($files['name']);
        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $fileType = $files['type'][$i];
                $fileSize = $files['size'][$i];
                $tmpName = $files['tmp_name'][$i];
                
                // Vérifier le type
                if (!in_array($fileType, $allowedTypes)) {
                    error_log("Type de fichier non autorisé: $fileType");
                    continue;
                }
                
                // Vérifier la taille
                if ($fileSize > $maxSize) {
                    error_log("Fichier trop volumineux: " . ($fileSize / 1024 / 1024) . "MB");
                    continue;
                }
                
                $extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                $filename = uniqid('car_') . '.' . $extension;
                $uploadPath = $uploadDir . $filename;
                
                if (move_uploaded_file($tmpName, $uploadPath)) {
                    $uploadedImages[] = '/assets/uploads/voitures/' . $filename;
                    error_log("Image uploadée avec succès: " . $filename);
                } else {
                    error_log("Erreur lors du déplacement du fichier: " . $files['name'][$i]);
                }
            } else {
                error_log("Erreur upload fichier " . $files['name'][$i] . ": " . $this->getUploadErrorMessage($files['error'][$i]));
            }
        }
        
        return $uploadedImages;
    }
    
    /**
     * AJOUTER DES IMAGES À UNE VOITURE
     */
    private function addImagesToVoiture($voiture_id, $imagePaths) {
        if (empty($imagePaths)) {
            return;
        }
        
        foreach ($imagePaths as $index => $imagePath) {
            // La première image devient principale
            $is_primary = ($index === 0) ? 1 : 0;
            
            $this->voitureModel->ajouterImage($voiture_id, $imagePath, $is_primary);
            error_log("Image ajoutée à la voiture {$voiture_id}: {$imagePath}");
        }
    }
    
    /**
     * GÉRER LES NOUVELLES IMAGES LORS DE LA MODIFICATION
     */
    private function handleNewImages($voiture_id, $files) {
        $newImages = $this->handleMultipleImagesUpload($files);
        
        if (empty($newImages)) {
            return;
        }
        
        // Vérifier si la voiture a déjà des images
        $voiture = $this->voitureModel->getVoitureById($voiture_id);
        $hasImages = !empty($voiture['images']);
        
        foreach ($newImages as $index => $imagePath) {
            // La première nouvelle image devient principale seulement s'il n'y a pas d'images existantes
            $is_primary = (!$hasImages && $index === 0) ? 1 : 0;
            
            $this->voitureModel->ajouterImage($voiture_id, $imagePath, $is_primary);
        }
    }
    
    /**
     * GÉRER LA SUPPRESSION D'IMAGES
     */
    private function handleDeleteImages($image_ids) {
        // Si c'est une chaîne, la convertir en tableau
        if (is_string($image_ids)) {
            $image_ids = explode(',', $image_ids);
        }
        
        foreach ($image_ids as $image_id) {
            $image_id = intval(trim($image_id));
            if ($image_id <= 0) continue;
            
            // Récupérer le chemin de l'image avant suppression
            $image = $this->voitureModel->getImageById($image_id);
            if ($image) {
                $file_path = dirname(__DIR__) . $image['image_path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                    error_log("Fichier supprimé: " . $file_path);
                }
            }
            $this->voitureModel->supprimerImage($image_id);
            error_log("Image supprimée de la BDD: " . $image_id);
        }
    }
    
    /**
     * UTILITAIRES
     */
    private function redirectWithSuccess($message, $url) {
        $_SESSION["success"] = $message;
        header("Location: $url");
        exit;
    }
    
    private function redirectWithError($message, $url) {
        $_SESSION["error"] = $message;
        header("Location: $url");
        exit;
    }
    
    private function getUploadErrorMessage($error_code) {
        switch ($error_code) {
            case UPLOAD_ERR_INI_SIZE:
                return "Le fichier dépasse la taille maximale autorisée par PHP";
            case UPLOAD_ERR_FORM_SIZE:
                return "Le fichier dépasse la taille maximale autorisée par le formulaire";
            case UPLOAD_ERR_PARTIAL:
                return "Le fichier n'a été que partiellement téléchargé";
            case UPLOAD_ERR_NO_FILE:
                return "Aucun fichier n'a été téléchargé";
            case UPLOAD_ERR_NO_TMP_DIR:
                return "Dossier temporaire manquant";
            case UPLOAD_ERR_CANT_WRITE:
                return "Échec de l'écriture du fichier sur le disque";
            case UPLOAD_ERR_EXTENSION:
                return "Une extension PHP a arrêté le téléchargement";
            default:
                return "Erreur inconnue: $error_code";
        }
    }
}

// ============================================
// ROUTEUR
// ============================================
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
$controller = new VoituresController();
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            $controller->add();
            break;
            
        case 'update':
            $controller->update();
            break;
            
        case 'delete':
            $controller->delete();
            break;
            
        case 'get':
            $controller->get();
            break;
            
        default:
            // Si on a un ID dans GET sans action spécifique, c'est une suppression
            if (isset($_GET['id']) && !empty($_GET['id'])) {
                $controller->delete();
            } else {
                $_SESSION["error"] = "Action non valide";
                header("Location: ../views/admin/voitures/index.php");
                exit;
            }
            break;
    }
} catch (Exception $e) {
    error_log("Exception dans le contrôleur: " . $e->getMessage());
    $_SESSION["error"] = "Une erreur est survenue: " . $e->getMessage();
    header("Location: ../views/admin/voitures/index.php");
    exit;
}
}
?>
