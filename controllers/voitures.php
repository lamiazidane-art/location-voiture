<?php
require_once "../Models/Voiture.php";
require_once "../Models/imageVoiture.php";
require_once "../Models/marque.php";
require_once "../Models/Category.php";

class VoitureController {
    private $voitureModel;
    private $imageModel;
    private $marqueModel;
    private $categoryModel;

    public function __construct() {
        $this->voitureModel = new Voiture();
        $this->imageModel = new ImageVoiture();
        $this->marqueModel = new Marque();
        $this->categoryModel = new Category();
    }

   
    
    // Afficher toutes les voitures
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $voitures = $this->voitureModel->getAllVoitures();
        require_once "../views/voiture/index.php";
    }

    // Afficher les détails d'une voiture
    public function show($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de voiture invalide";
            header("Location: index.php");
            exit;
        }
        
        $voiture = $this->voitureModel->getVoitureWithImages($id);

        if (!$voiture) {
            $_SESSION["error"] = "Voiture introuvable !";
            header("Location: index.php");
            exit;
        }

        require_once "../views/voiture/show.php";
    }

    // Formulaire d'ajout
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $marques = $this->marqueModel->getAllMarques();
        $categories = $this->categoryModel->getCategories();
        require_once "../views/voiture/add.php";
    }

    // Formulaire de modification
    public function edit($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de voiture invalide";
            header("Location: index.php");
            exit;
        }
        
        $voiture = $this->voitureModel->getVoitureWithImages($id);
        if (!$voiture) {
            $_SESSION["error"] = "Voiture introuvable";
            header("Location: index.php");
            exit;
        }
        
        $marques = $this->marqueModel->getAllMarques();
        $categories = $this->categoryModel->getCategories();
        require_once "../views/voiture/edit.php";
    }

    // ==================== CRUD PRINCIPAL ====================

    // Ajouter une voiture
    public function ajouter() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: add.php");
            exit;
        }
        
        $errors = $this->validateVoitureData($_POST);
        
        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
            header("Location: add.php");
            exit;
        }
        
        // Récupération des données
        $marque_id = filter_var($_POST['marque_id'], FILTER_VALIDATE_INT);
        $categorie_id = filter_var($_POST['categorie_id'], FILTER_VALIDATE_INT);
        $modele = trim(htmlspecialchars($_POST['modele']));
        $prix_jour = filter_var($_POST['prix_jour'], FILTER_VALIDATE_FLOAT);
        $description = trim(htmlspecialchars($_POST['description']));
        $disponible = isset($_POST['disponible']) ? 1 : 0;
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';
        $kilometrage = filter_var($_POST['kilometrage'], FILTER_VALIDATE_INT);
        $transmission = trim(htmlspecialchars($_POST['transmission']));
        $couleur = trim(htmlspecialchars($_POST['couleur']));
        $carburant = $_POST['carburant'] ?? '';
        $places = filter_var($_POST['places'], FILTER_VALIDATE_INT);
        $caution = filter_var($_POST['caution'], FILTER_VALIDATE_FLOAT);
        
        // Ajout de la voiture
        $result = $this->voitureModel->addVoiture(
            $marque_id, $categorie_id, $modele, $prix_jour, $description,
            $disponible, $status, $kilometrage, $transmission, $couleur,
            $carburant, $places, $caution
        );
        
        if ($result) {
            $voiture_id = $this->voitureModel->getLastInsertId();
            
            // Gestion des images
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $this->handleImageUpload($voiture_id, $_FILES['images']);
            }
            
            $_SESSION["success"] = "Voiture ajoutée avec succès";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de l'ajout de la voiture";
            header("Location: add.php");
            exit;
        }
    }

    // Modifier une voiture
    public function modifier($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: edit.php?id=" . $id);
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de voiture invalide";
            header("Location: index.php");
            exit;
        }
        
        // Vérifier si la voiture existe
        $existingVoiture = $this->voitureModel->getVoitureById($id);
        if (!$existingVoiture) {
            $_SESSION["error"] = "Voiture introuvable";
            header("Location: index.php");
            exit;
        }
        
        $errors = $this->validateVoitureData($_POST);
        
        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
            header("Location: edit.php?id=" . $id);
            exit;
        }
        
        // Récupération des données
        $marque_id = filter_var($_POST['marque_id'], FILTER_VALIDATE_INT);
        $categorie_id = filter_var($_POST['categorie_id'], FILTER_VALIDATE_INT);
        $modele = trim(htmlspecialchars($_POST['modele']));
        $prix_jour = filter_var($_POST['prix_jour'], FILTER_VALIDATE_FLOAT);
        $description = trim(htmlspecialchars($_POST['description']));
        $disponible = isset($_POST['disponible']) ? 1 : 0;
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';
        $kilometrage = filter_var($_POST['kilometrage'], FILTER_VALIDATE_INT);
        $transmission = trim(htmlspecialchars($_POST['transmission']));
        $couleur = trim(htmlspecialchars($_POST['couleur']));
        $carburant = $_POST['carburant'] ?? '';
        $places = filter_var($_POST['places'], FILTER_VALIDATE_INT);
        $caution = filter_var($_POST['caution'], FILTER_VALIDATE_FLOAT);
        
        $result = $this->voitureModel->updateVoiture(
            $id, $marque_id, $categorie_id, $modele, $prix_jour, $description,
            $disponible, $status, $kilometrage, $transmission, $couleur,
            $carburant, $places, $caution
        );
        
        if ($result) {
            // Gestion des nouvelles images
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $this->handleImageUpload($id, $_FILES['images']);
            }
            
            $_SESSION["success"] = "Voiture modifiée avec succès";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de la modification";
            header("Location: edit.php?id=" . $id);
            exit;
        }
    }

    // Supprimer une voiture
    public function supprimer($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de voiture invalide";
            header("Location: index.php");
            exit;
        }
        
        // Vérifier si la voiture existe
        $voiture = $this->voitureModel->getVoitureById($id);
        if (!$voiture) {
            $_SESSION["error"] = "Voiture introuvable";
            header("Location: index.php");
            exit;
        }
        
        // Supprimer les images physiquement et de la base
        $images = $this->imageModel->getImagesByVoitures($id);
        foreach ($images as $image) {
            $this->deleteImageFile($image['image_path']);
            $this->imageModel->SupprimerImageVoiture($image['id']);
        }
        
        // Supprimer la voiture
        $result = $this->voitureModel->deleteVoiture($id);
        
        if ($result) {
            $_SESSION["success"] = "Voiture supprimée avec succès";
        } else {
            $_SESSION["error"] = "Erreur lors de la suppression";
        }
        
        header("Location: index.php");
        exit;
    }

    // ==================== GESTION DES IMAGES ====================

    // Ajouter des images à une voiture existante
    public function ajouterImages($voiture_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        $voiture_id = filter_var($voiture_id, FILTER_VALIDATE_INT);
        if (!$voiture_id || $voiture_id <= 0) {
            $_SESSION["error"] = "ID de voiture invalide";
            header("Location: index.php");
            exit;
        }
        
        // Vérifier si la voiture existe
        $voiture = $this->voitureModel->getVoitureById($voiture_id);
        if (!$voiture) {
            $_SESSION["error"] = "Voiture introuvable";
            header("Location: index.php");
            exit;
        }
        
        if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
            $this->handleImageUpload($voiture_id, $_FILES['images']);
            $_SESSION["success"] = "Images ajoutées avec succès";
        } else {
            $_SESSION["error"] = "Aucune image sélectionnée";
        }
        
        header("Location: edit.php?id=" . $voiture_id);
        exit;
    }

    // Supprimer une image spécifique
    public function supprimerImage($image_id, $voiture_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        $image_id = filter_var($image_id, FILTER_VALIDATE_INT);
        $voiture_id = filter_var($voiture_id, FILTER_VALIDATE_INT);
        
        if (!$image_id || $image_id <= 0) {
            $_SESSION["error"] = "ID d'image invalide";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        // Récupérer l'image
        $image = $this->imageModel->getImageById($image_id);
        if (!$image) {
            $_SESSION["error"] = "Image introuvable";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        // Vérifier que l'image appartient bien à la voiture
        if ($image['voiture_id'] != $voiture_id) {
            $_SESSION["error"] = "Cette image n'appartient pas à cette voiture";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        // Supprimer le fichier physique
        $this->deleteImageFile($image['image_path']);
        
        // Supprimer de la base de données
        $result = $this->imageModel->SupprimerImageVoiture($image_id);
        
        if ($result > 0) {
            // Si l'image supprimée était principale, définir une nouvelle image principale
            if ($image['is_primary'] == 1) {
                $this->setFirstImageAsPrimary($voiture_id);
            }
            $_SESSION["success"] = "Image supprimée avec succès";
        } else {
            $_SESSION["error"] = "Erreur lors de la suppression de l'image";
        }
        
        header("Location: edit.php?id=" . $voiture_id);
        exit;
    }

    // Définir une image comme principale
    public function setPrimaryImage($image_id, $voiture_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        $image_id = filter_var($image_id, FILTER_VALIDATE_INT);
        $voiture_id = filter_var($voiture_id, FILTER_VALIDATE_INT);
        
        if (!$image_id || $image_id <= 0) {
            $_SESSION["error"] = "ID d'image invalide";
            header("Location: edit.php?id=" . $voiture_id);
            exit;
        }
        
        // Réinitialiser toutes les images de cette voiture à is_primary = 0
        $resetQuery = $this->imageModel->Conx_DataBase->prepare(
            "UPDATE vehicule_images SET is_primary = 0 WHERE voiture_id = :voiture_id"
        );
        $resetQuery->bindParam(":voiture_id", $voiture_id);
        $resetQuery->execute();
        
        // Définir la nouvelle image principale
        $updateQuery = $this->imageModel->Conx_DataBase->prepare(
            "UPDATE vehicule_images SET is_primary = 1 WHERE id = :id"
        );
        $updateQuery->bindParam(":id", $image_id);
        $result = $updateQuery->execute();
        
        if ($result) {
            $_SESSION["success"] = "Image principale mise à jour";
        } else {
            $_SESSION["error"] = "Erreur lors de la mise à jour";
        }
        
        header("Location: edit.php?id=" . $voiture_id);
        exit;
    }

    // ==================== FILTRES ====================

    // Filtrer les voitures par catégorie
    public function filterByCategory($category_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $category_id = filter_var($category_id, FILTER_VALIDATE_INT);
        if (!$category_id || $category_id <= 0) {
            $_SESSION["error"] = "Catégorie invalide";
            header("Location: index.php");
            exit;
        }
        
        $category = $this->categoryModel->getCategoryId($category_id);
        if (!$category) {
            $_SESSION["error"] = "Catégorie introuvable";
            header("Location: index.php");
            exit;
        }
        
        $voitures = $this->voitureModel->getVoituresByCategory($category_id);
        require_once "../views/voiture/filter.php";
    }

    // Filtrer les voitures par marque
    public function filterByMarque($marque_id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $marque_id = filter_var($marque_id, FILTER_VALIDATE_INT);
        if (!$marque_id || $marque_id <= 0) {
            $_SESSION["error"] = "Marque invalide";
            header("Location: index.php");
            exit;
        }
        
        $marque = $this->marqueModel->getMarqueId($marque_id);
        if (!$marque) {
            $_SESSION["error"] = "Marque introuvable";
            header("Location: index.php");
            exit;
        }
        
        $voitures = $this->voitureModel->getVoituresByMarque($marque_id);
        require_once "../views/voiture/filter.php";
    }

    // ==================== UTILITAIRES ====================

    // Changer le statut disponible/non disponible
    public function toggleDisponible($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            $_SESSION["error"] = "ID de voiture invalide";
            header("Location: index.php");
            exit;
        }
        
        $voiture = $this->voitureModel->getVoitureById($id);
        if (!$voiture) {
            $_SESSION["error"] = "Voiture introuvable";
            header("Location: index.php");
            exit;
        }
        
        $newDisponible = $voiture['disponible'] ? 0 : 1;
        $result = $this->voitureModel->updateVoiture(
            $id, $voiture['marque_id'], $voiture['categorie_id'], $voiture['modele'],
            $voiture['prix_jour'], $voiture['description'], $newDisponible,
            $voiture['status'], $voiture['kilometrage'], $voiture['transmission'],
            $voiture['couleur'], $voiture['carburant'], $voiture['places'], $voiture['caution']
        );
        
        if ($result) {
            $_SESSION["success"] = "Statut de disponibilité modifié";
        } else {
            $_SESSION["error"] = "Erreur lors de la modification";
        }
        
        header("Location: index.php");
        exit;
    }

    // Validation des données de la voiture
// Validation des données de la voiture
private function validateVoitureData($data) {
    $errors = [];
    
    // Marque
    $marque_id = filter_var($data['marque_id'] ?? 0, FILTER_VALIDATE_INT);
    if (!$marque_id || $marque_id <= 0) {
        $errors[] = "La marque est requise";
    } else {
        $marque = $this->marqueModel->getMarqueId($marque_id);
        if (!$marque) {
            $errors[] = "La marque sélectionnée n'existe pas";
        }
    }
    
    // Catégorie
    $categorie_id = filter_var($data['categorie_id'] ?? 0, FILTER_VALIDATE_INT);
    if (!$categorie_id || $categorie_id <= 0) {
        $errors[] = "La catégorie est requise";
    } else {
        $category = $this->categoryModel->getCategoryId($categorie_id);
        if (!$category) {
            $errors[] = "La catégorie sélectionnée n'existe pas";
        }
    }
    
    // Modèle
    $modele = trim($data['modele'] ?? '');
    if (empty($modele)) {
        $errors[] = "Le modèle est requis";
    } elseif (strlen($modele) < 2) {
        $errors[] = "Le modèle doit contenir au moins 2 caractères";
    } elseif (strlen($modele) > 50) {
        $errors[] = "Le modèle doit contenir au maximum 50 caractères";
    } elseif (!preg_match("/^[a-zA-Z0-9\s\-_]+$/", $modele)) {
        $errors[] = "Le modèle ne peut contenir que des lettres, chiffres, espaces, tirets et underscores";
    }
    
    // Prix par jour
    $prix_jour = filter_var($data['prix_jour'] ?? 0, FILTER_VALIDATE_FLOAT);
    if ($prix_jour <= 0) {
        $errors[] = "Le prix par jour doit être supérieur à 0";
    } elseif ($prix_jour > 10000) {
        $errors[] = "Le prix par jour ne peut pas dépasser 10 000 €";
    }
    
    // Description
    $description = trim($data['description'] ?? '');
    if (empty($description)) {
        $errors[] = "La description est requise";
    } elseif (strlen($description) < 10) {
        $errors[] = "La description doit contenir au moins 10 caractères";
    } elseif (strlen($description) > 5000) {
        $errors[] = "La description ne peut pas dépasser 5000 caractères";
    }
    
    // Kilométrage
    $kilometrage = filter_var($data['kilometrage'] ?? 0, FILTER_VALIDATE_INT);
    if ($kilometrage < 0) {
        $errors[] = "Le kilométrage ne peut pas être négatif";
    } elseif ($kilometrage > 1000000) {
        $errors[] = "Le kilométrage ne peut pas dépasser 1 000 000 km";
    }
    
    // Transmission
    $transmission = trim($data['transmission'] ?? '');
    $allowedTransmissions = ['manuelle', 'automatique', 'semi-automatique'];
    if (empty($transmission)) {
        $errors[] = "La transmission est requise";
    } elseif (!in_array(strtolower($transmission), $allowedTransmissions)) {
        $errors[] = "Transmission non valide. Choisir parmi : " . implode(', ', $allowedTransmissions);
    }
    
    // Couleur
    $couleur = trim($data['couleur'] ?? '');
    if (empty($couleur)) {
        $errors[] = "La couleur est requise";
    } elseif (strlen($couleur) < 2) {
        $errors[] = "La couleur doit contenir au moins 2 caractères";
    } elseif (strlen($couleur) > 30) {
        $errors[] = "La couleur doit contenir au maximum 30 caractères";
    }
    
    // Carburant - CORRECTION AVEC LES VALEURS EXACTES DE VOTRE ENUM
    $carburant = $data['carburant'] ?? '';
    $allowedFuels = ['essence', 'diesel', 'electrique', 'hybride', 'gpl', 'gnv'];
    
    if (empty($carburant)) {
        $errors[] = "Le carburant est requis";
    } elseif (!in_array($carburant, $allowedFuels)) {
        $errors[] = "Carburant non valide. Choisir parmi : essence, diesel, electrique, hybride, gpl, gnv";
    }
    
    // Places
    $places = filter_var($data['places'] ?? 0, FILTER_VALIDATE_INT);
    if ($places <= 0) {
        $errors[] = "Le nombre de places doit être supérieur à 0";
    } elseif ($places > 9) {
        $errors[] = "Le nombre de places ne peut pas dépasser 9";
    }
    
    // Caution
    $caution = filter_var($data['caution'] ?? 0, FILTER_VALIDATE_FLOAT);
    if ($caution <= 0) {
        $errors[] = "La caution doit être supérieure à 0";
    } elseif ($caution > 5000) {
        $errors[] = "La caution ne peut pas dépasser 5 000 €";
    } elseif ($caution < $prix_jour) {
        $errors[] = "La caution doit être au moins égale au prix journalier";
    }
    
    return $errors;
}

    // Gérer l'upload des images
    private function handleImageUpload($voiture_id, $files) {
        $uploadDir = $_SERVER['DOCUMENT_ROOT'] . "/uploads/voitures/";
        
        // Créer le dossier s'il n'existe pas
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        // Vérifier si c'est la première image de la voiture
        $existingImages = $this->imageModel->getImagesByVoitures($voiture_id);
        $isFirstImage = empty($existingImages);
        
        $imageCount = count($files['name']);
        $maxSortOrder = 0;
        
        // Récupérer l'ordre maximum existant
        if (!empty($existingImages)) {
            foreach ($existingImages as $img) {
                if ($img['sort_order'] > $maxSortOrder) {
                    $maxSortOrder = $img['sort_order'];
                }
            }
        }
        
        for ($i = 0; $i < $imageCount; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                // Générer un nom de fichier unique
                $fileExtension = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
                $targetFile = $uploadDir . $fileName;
                
                // Vérifier le type de fichier
                $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($fileExtension, $allowedTypes)) {
                    // Vérifier la taille du fichier (max 5MB)
                    if ($files['size'][$i] <= 5 * 1024 * 1024) {
                        if (move_uploaded_file($files['tmp_name'][$i], $targetFile)) {
                            // Définir l'image comme principale si c'est la première
                            $isPrimary = ($isFirstImage && $i === 0) ? 1 : 0;
                            $sortOrder = $maxSortOrder + $i + 1;
                            
                            // Chemin relatif pour la base de données
                            $relativePath = "uploads/voitures/" . $fileName;
                            
                            $this->imageModel->AjouterImageVoiture($voiture_id, $relativePath, $isPrimary, $sortOrder);
                        }
                    }
                }
            }
        }
    }

    // Supprimer un fichier image physiquement
    private function deleteImageFile($image_path) {
        $fullPath = $_SERVER['DOCUMENT_ROOT'] . "/" . $image_path;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    // Définir la première image comme principale si aucune n'est principale
    private function setFirstImageAsPrimary($voiture_id) {
        $images = $this->imageModel->getImagesByVoitures($voiture_id);
        if (!empty($images)) {
            $this->setPrimaryImage($images[0]['id'], $voiture_id);
        }
    }
    // ==================== FILTRES AVANCÉS ====================

// Filtrer les voitures par carburant
public function filterByCarburant($carburant) {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo "Méthode non autorisée";
        exit;
    }
    
    $allowedFuels = ['essence', 'diesel', 'electrique', 'hybride', 'gpl', 'gnv'];
    
    if (empty($carburant) || !in_array($carburant, $allowedFuels)) {
        $_SESSION["error"] = "Carburant non valide";
        header("Location: index.php");
        exit;
    }
    
    $voitures = $this->voitureModel->getVoituresByCarburant($carburant);
    $filterName = $this->getCarburantLabel($carburant);
    require_once "../views/voiture/filter.php";
}

// Filtrer les voitures par transmission
public function filterByTransmission($transmission) {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo "Méthode non autorisée";
        exit;
    }
    
    $allowedTransmissions = ['manuelle', 'automatique', 'semi-automatique'];
    
    if (empty($transmission) || !in_array(strtolower($transmission), $allowedTransmissions)) {
        $_SESSION["error"] = "Transmission non valide";
        header("Location: index.php");
        exit;
    }
    
    $voitures = $this->voitureModel->getVoituresByTransmission($transmission);
    $filterName = ucfirst($transmission);
    require_once "../views/voiture/filter.php";
}

// Filtrer les voitures par prix (min et max)
public function filterByPrice($min_price, $max_price) {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo "Méthode non autorisée";
        exit;
    }
    
    $min_price = filter_var($min_price, FILTER_VALIDATE_FLOAT);
    $max_price = filter_var($max_price, FILTER_VALIDATE_FLOAT);
    
    if ($min_price === false || $min_price < 0) {
        $min_price = 0;
    }
    
    if ($max_price === false || $max_price <= 0) {
        $max_price = 10000;
    }
    
    if ($min_price > $max_price) {
        $_SESSION["error"] = "Le prix minimum ne peut pas être supérieur au prix maximum";
        header("Location: index.php");
        exit;
    }
    
    $voitures = $this->voitureModel->getVoituresByPriceRange($min_price, $max_price);
    $filterName = "Prix entre $min_price € et $max_price €";
    require_once "../views/voiture/filter.php";
}

// Filtrer les voitures par plusieurs critères (filtre avancé)
public function filterAdvanced() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo "Méthode non autorisée";
        exit;
    }
    
    $filters = [];
    
    // Marque
    $marque_id = filter_var($_GET['marque_id'] ?? 0, FILTER_VALIDATE_INT);
    if ($marque_id > 0) {
        $filters['marque_id'] = $marque_id;
    }
    
    // Catégorie
    $categorie_id = filter_var($_GET['categorie_id'] ?? 0, FILTER_VALIDATE_INT);
    if ($categorie_id > 0) {
        $filters['categorie_id'] = $categorie_id;
    }
    
    // Carburant
    $carburant = $_GET['carburant'] ?? '';
    $allowedFuels = ['essence', 'diesel', 'electrique', 'hybride', 'gpl', 'gnv'];
    if (!empty($carburant) && in_array($carburant, $allowedFuels)) {
        $filters['carburant'] = $carburant;
    }
    
    // Transmission
    $transmission = $_GET['transmission'] ?? '';
    $allowedTransmissions = ['manuelle', 'automatique', 'semi-automatique'];
    if (!empty($transmission) && in_array(strtolower($transmission), $allowedTransmissions)) {
        $filters['transmission'] = $transmission;
    }
    
    // Prix
    $min_price = filter_var($_GET['min_price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $max_price = filter_var($_GET['max_price'] ?? 10000, FILTER_VALIDATE_FLOAT);
    if ($min_price > 0 || $max_price < 10000) {
        $filters['min_price'] = $min_price;
        $filters['max_price'] = $max_price;
    }
    
    // Places
    $places = filter_var($_GET['places'] ?? 0, FILTER_VALIDATE_INT);
    if ($places > 0 && $places <= 9) {
        $filters['places'] = $places;
    }
    
    // Disponibilité
    $disponible = filter_var($_GET['disponible'] ?? -1, FILTER_VALIDATE_INT);
    if ($disponible >= 0) {
        $filters['disponible'] = $disponible;
    }
    
    $voitures = $this->voitureModel->getVoituresAdvanced($filters);
    require_once "../views/voiture/filter_advanced.php";
}

// Obtenir le libellé du carburant
private function getCarburantLabel($carburant) {
    $labels = [
        'essence' => 'Essence',
        'diesel' => 'Diesel',
        'electrique' => 'Électrique',
        'hybride' => 'Hybride',
        'gpl' => 'GPL',
        'gnv' => 'GNV'
    ];
    return $labels[$carburant] ?? $carburant;
}

}
?>