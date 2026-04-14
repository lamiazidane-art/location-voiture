<?php
require_once "../Models/Category.php";

class CategoryController {
    private $categoryModel;

    public function __construct() {
        $this->categoryModel = new Category(); 
    }

    // Afficher toutes les catégories
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $categories = $this->categoryModel->getCategories();
        require_once "../views/category/index.php";
    }

    // Afficher une catégorie
    public function show($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION["error"] = "ID de catégorie invalide";
            header("Location: index.php");
            exit;
        }
        
        $category = $this->categoryModel->getCategoryId($id);

        if (!$category) {
            $_SESSION["error"] = "Catégorie introuvable !";
            header("Location: index.php");
            exit;
        }

        require_once "../views/category/show.php";
    }

    // Ajouter une catégorie
    public function ajouter() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: add.php");
            exit; 
        }
        
        $category_name = trim($_POST['category_name'] ?? '');
        $errors = [];
        
        
        if(empty($category_name)) {
            $errors[] = "Le nom de la catégorie est requis";
        } elseif(strlen($category_name) < 2) {
            $errors[] = "Le nom doit contenir au moins 2 caractères";
        } elseif(strlen($category_name) > 50) {
            $errors[] = "Le nom doit contenir au maximum 50 caractères";
        } elseif(!preg_match("/^[a-zA-Z0-9\s\-_]+$/", $category_name)) {
            $errors[] = "Le nom ne peut contenir que des lettres, chiffres, espaces, tirets et underscores";
        } else {
           
            $existingCategories = $this->categoryModel->getCategories();
            foreach ($existingCategories as $existing) {
                if (strtolower($existing['category_name']) === strtolower($category_name)) {
                    $errors[] = "La catégorie '$category_name' existe déjà";
                    break;
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION["errors"] = $errors; 
            header("Location: add.php");
            exit;
        }
        
        $result = $this->categoryModel->AjouterCategory($category_name);
        
        if ($result > 0) {
            $_SESSION["success"] = "Catégorie ajoutée avec succès";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de l'ajout de la catégorie";
            header("Location: add.php");
            exit;
        }
    }

    // Modifier une catégorie
    public function modifier($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: edit.php?id=" . $id);
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION["error"] = "ID de catégorie invalide";
            header("Location: index.php");
            exit;
        }
        
        // Vérifier si la catégorie existe
        $existingCategory = $this->categoryModel->getCategoryId($id);
        if (!$existingCategory) {
            $_SESSION["error"] = "Catégorie introuvable";
            header("Location: index.php");
            exit;
        }
        
        $category_name = trim($_POST['category_name'] ?? '');
        $errors = [];
        
        
        if(empty($category_name)) {
            $errors[] = "Le nom de la catégorie est requis";
        } elseif(strlen($category_name) < 2) {
            $errors[] = "Le nom doit contenir au moins 2 caractères";
        } elseif(strlen($category_name) > 50) {
            $errors[] = "Le nom doit contenir au maximum 50 caractères";
        } elseif(!preg_match("/^[a-zA-Z0-9\s\-_]+$/", $category_name)) {
            $errors[] = "Le nom ne peut contenir que des lettres, chiffres, espaces, tirets et underscores";
        } else {
           
            $existingCategories = $this->categoryModel->getCategories();
            foreach ($existingCategories as $category) {
                if ($category['id_category'] != $id && strtolower($category['category_name']) === strtolower($category_name)) {
                    $errors[] = "La catégorie '$category_name' existe déjà";
                    break;
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
            header("Location: edit.php?id=" . $id);
            exit;
        }
        
        $result = $this->categoryModel->ModifierCategory($id, $category_name);
        
        if ($result > 0) {
            $_SESSION["success"] = "Catégorie modifiée avec succès";
            header("Location: index.php");
            exit;
        } elseif ($result === 0) {
            $_SESSION["warning"] = "Aucune modification effectuée";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de la modification de la catégorie";
            header("Location: edit.php?id=" . $id);
            exit;
        }
    }

    // Supprimer une catégorie 
    public function supprimer($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION["error"] = "ID de catégorie invalide";
            header("Location: index.php");
            exit;
        }
        
        
        $category = $this->categoryModel->getCategoryId($id);
        if (!$category) {
            $_SESSION["error"] = "Catégorie introuvable";
            header("Location: index.php");
            exit;
        }
        
        
        $carsCount = $this->categoryModel->countAssociatedCars($id);
        
        if ($carsCount > 0) {
            $_SESSION["error"] = "Impossible de supprimer la catégorie '" . htmlspecialchars($category['category_name']) . "' car elle est associée à $carsCount voiture(s). Veuillez d'abord supprimer ou réaffecter ces voitures.";
            header("Location: index.php");
            exit;
        }
        
        $result = $this->categoryModel->DeleteCategory($id);
        
        if ($result === 0) {
            $_SESSION["error"] = "Aucune catégorie trouvée avec cet ID";
        } elseif (is_numeric($result) && $result > 0) {
            $_SESSION["success"] = "Catégorie supprimée avec succès";
        } else {
            $_SESSION["error"] = "Erreur lors de la suppression : " . $result;
        }
        
        header("Location: index.php");
        exit;
    }
}
?>