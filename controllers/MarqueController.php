<?php
require_once "../Models/marque.php";

class MarqueController {
    private $marqueModel;

    public function __construct() {
        $this->marqueModel = new Marque(); 
    }

    // afficher toutes les marques
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $marques = $this->marqueModel->getAllMarques();
        require_once "../views/marque/index.php";
    }

    // afficher une marque
    public function show($id_marque) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo "Méthode non autorisée";
            exit;
        }
        
        $id_marque = filter_var($id_marque, FILTER_VALIDATE_INT);
        if (!$id_marque) {
            $_SESSION["error"] = "ID de marque invalide";
            header("Location: index.php");
            exit;
        }
        
        $marque = $this->marqueModel->getMarqueId($id_marque);

        if (!$marque) {
            $_SESSION["error"] = "Marque introuvable !";
            header("Location: index.php");
            exit;
        }

        require_once "../views/marque/show.php";
    }

    // ajouter marque
    public function ajouter() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: add.php");
            exit; 
        }
        
        $nom = trim($_POST['nom'] ?? '');
        $logo = $_POST['logo'] ?? null;
        $errors = [];
        
        
        if(empty($nom)) {
            $errors[] = "Le nom est requis";
        } elseif(strlen($nom) < 2) {
            $errors[] = "Le nom doit contenir au moins 2 caractères";
        } elseif(strlen($nom) > 50) {
            $errors[] = "Le nom doit contenir au maximum 50 caractères";
        } else {
            $existingMarques = $this->marqueModel->getAllMarques(); 
            foreach ($existingMarques as $existing) {
                if (strtolower($existing['nom']) === strtolower($nom)) {
                    $errors[] = "La marque '$nom' existe déjà";
                    break; 
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION["errors"] = $errors; 
            header("Location: add.php");
            exit;
        }
        
        $result = $this->marqueModel->AjouterMarque($nom, $logo);
        
        if (is_numeric($result) && $result > 0) {
            $_SESSION["success"] = "Marque ajoutée avec succès";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de l'ajout de la marque";
            header("Location: add.php");
            exit;
        }
    }

    // modifier marque
    public function modifier($id) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: edit.php?id=" . $id);
            exit;
        }
        
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if (!$id) {
            $_SESSION["error"] = "ID de marque invalide";
            header("Location: index.php");
            exit;
        }
        
        
        $existingMarque = $this->marqueModel->getMarqueId($id);
        if (!$existingMarque) {
            $_SESSION["error"] = "Marque introuvable";
            header("Location: index.php");
            exit;
        }
        
        $nom = trim($_POST['nom'] ?? '');
        $logo = $_POST['logo'] ?? null;
        $errors = [];
        
        
        if(empty($nom)) {
            $errors[] = "Le nom est requis";
        } elseif(strlen($nom) < 2) {
            $errors[] = "Le nom doit contenir au moins 2 caractères";
        } elseif(strlen($nom) > 50) {
            $errors[] = "Le nom doit contenir au maximum 50 caractères";
        } else {
          
            $existingMarques = $this->marqueModel->getAllMarques();
            foreach ($existingMarques as $marque) {
               
                if ($marque['id_marque'] != $id && strtolower($marque['nom']) === strtolower($nom)) {
                    $errors[] = "La marque '$nom' existe déjà";
                    break;
                }
            }
        }
        
        if (!empty($errors)) {
            $_SESSION["errors"] = $errors;
            header("Location: edit.php?id=" . $id);
            exit;
        }
        
        $result = $this->marqueModel->ModifierMarque($id, $nom, $logo);
        
        if ($result > 0) {
            $_SESSION["success"] = "Marque modifiée avec succès";
            header("Location: index.php");
            exit;
        } elseif ($result === 0) {
            $_SESSION["warning"] = "Aucune modification effectuée";
            header("Location: index.php");
            exit;
        } else {
            $_SESSION["error"] = "Erreur lors de la modification de la marque";
            header("Location: edit.php?id=" . $id);
            exit;
        }
    }

    // supprimer marque
    public function supprimer($id_marque) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION["error"] = "Méthode non autorisée";
            header("Location: index.php");
            exit;
        }
        
        $id_marque = filter_var($id_marque, FILTER_VALIDATE_INT);
        if (!$id_marque) {
            $_SESSION["error"] = "ID de marque invalide";
            header("Location: index.php");
            exit;
        }
        
        
        $marque = $this->marqueModel->getMarqueId($id_marque);
        if (!$marque) {
            $_SESSION["error"] = "Marque introuvable";
            header("Location: index.php");
            exit;
        }
        
       
        $carsCount = $this->marqueModel->countAssociatedCars($id_marque);
        
        if ($carsCount > 0) {
            $_SESSION["error"] = "Impossible de supprimer la marque '" . htmlspecialchars($marque['nom']) . "' car elle est associée à $carsCount voiture(s). Veuillez d'abord supprimer ou réaffecter ces voitures.";
            header("Location: index.php");
            exit;
        }
        
        
        $result = $this->marqueModel->SupprimerMarque($id_marque);
        
        if ($result === 0) {
            $_SESSION["error"] = "Aucune marque trouvée avec cet ID";
        } elseif (is_numeric($result) && $result > 0) {
            $_SESSION["success"] = "Marque supprimée avec succès";
        } else {
            $_SESSION["error"] = "Erreur lors de la suppression : " . $result;
        }
        
        header("Location: index.php");
        exit;
    }
}
?>