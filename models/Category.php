<?php
require_once dirname(__DIR__) . '/config/Database.php';

class Category extends Database
{
    private $Conx_DataBase;
    
    public function __construct()
    {
        $this->Conx_DataBase = $this->connect_Db();
    }
    
    // Récupérer toutes les catégories 
    public function getCategories()
    {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM categories ORDER BY category_name ASC");
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC); 
    }
    
    // Récupérer une catégorie par son id
    public function getCategoryId($id)
    {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM categories WHERE id_category = :id");
        $query->bindParam(':id', $id);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC); 
    }

    // Vérifier si la catégorie a des voitures associées 
    public function hasAssociatedCars($id_category) {
        $query = $this->Conx_DataBase->prepare(
            "SELECT COUNT(*) as count FROM voitures WHERE categorie_id = :id_category"
        );
        $query->bindParam(":id_category", $id_category);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }
    
    // Compter le nombre de voitures associées
    public function countAssociatedCars($id_category) {
        $query = $this->Conx_DataBase->prepare(
            "SELECT COUNT(*) as count FROM voitures WHERE categorie_id = :id_category"
        );
        $query->bindParam(":id_category", $id_category);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }

    // Récupérer toutes les voitures d'une catégorie
    public function All_VoituresByCategory($id_category) {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM voitures WHERE categorie_id = :id_category");
        $query->bindParam(":id_category", $id_category);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    // Ajouter une catégorie
    public function AjouterCategory($category_name)
    {
        try {
            $query = $this->Conx_DataBase->prepare("INSERT INTO categories (category_name) VALUES (:category_name)");
            $query->bindParam(':category_name', $category_name);
            $query->execute();
            return $query->rowCount();
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }

    // Supprimer une catégorie (AVEC VÉRIFICATION)
    public function DeleteCategory($id)
    {
        
        if ($this->hasAssociatedCars($id)) {
            return "Impossible de supprimer : cette catégorie est associée à des voitures";
        }
        
        try {
            $query = $this->Conx_DataBase->prepare("DELETE FROM categories WHERE id_category = :id");
            $query->bindParam(':id', $id);
            $query->execute();
            return $query->rowCount();
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }

    // Modifier une catégorie
    public function ModifierCategory($id, $category_name)
    {
        try {
            $query = $this->Conx_DataBase->prepare("UPDATE categories SET category_name = :category_name WHERE id_category = :id");
            $query->bindParam(':category_name', $category_name);
            $query->bindParam(':id', $id);
            $query->execute();
            return $query->rowCount();
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
}
?>