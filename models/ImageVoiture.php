<?php
require_once __DIR__ . '/../config/Database.php';

class ImageVoiture extends Database
{
    private $Conx_DataBase;
    public function __construct()
    {
        $this->Conx_DataBase = $this->connect_Db();
    }
    //pour recuperer tous les images d'une voiture
    public function getImagesByVoitures($voiture_id){
        $query=$this->Conx_DataBase->prepare("SELECT * FROM vehicule_images WHERE voiture_id=:voiture_id");
        $query->bindParam(":voiture_id",$voiture_id);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
    //pour ajouter une image d'une voiture
    public function AjouterImageVoiture($voiture_id,$image_path,$is_primary,$sort_order){
        $query=$this->Conx_DataBase->prepare("INSERT INTO vehicule_images (voiture_id, image_path, is_primary, sort_order) VALUES (:voiture_id, :image_path, :is_primary, :sort_order)");
        $query->bindParam(":voiture_id",$voiture_id);
        $query->bindParam(":image_path",$image_path);
        $query->bindParam(":is_primary",$is_primary);
        $query->bindParam(":sort_order",$sort_order);
        try {
            $query->execute();
            return $this->Conx_DataBase->lastInsertId(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
    //pour supprimer une image d'une voiture
    public function SupprimerImageVoiture($id){
        $query=$this->Conx_DataBase->prepare("DELETE FROM vehicule_images WHERE id=:id");
        $query->bindParam(":id",$id);
        try {
            $query->execute();
            return $query->rowCount(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
    //pour modifier une image d'une voiture
    public function ModifierImageVoiture($id, $voiture_id, $image_path, $is_primary, $sort_order){
        $query = $this->Conx_DataBase->prepare("UPDATE vehicule_images SET voiture_id = :voiture_id, image_path = :image_path, is_primary = :is_primary, sort_order = :sort_order WHERE id = :id");
        $query->bindParam(":id", $id);
        $query->bindParam(":voiture_id", $voiture_id);
        $query->bindParam(":image_path", $image_path);
        $query->bindParam(":is_primary", $is_primary);
        $query->bindParam(":sort_order", $sort_order);

        try {
            $query->execute();
            return $query->rowCount(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
    //pour recuperer l'image principale d'une voiture
    public function getPrimaryImage($voiture_id){
    $query = $this->Conx_DataBase->prepare("SELECT * FROM vehicule_images WHERE voiture_id = :voiture_id AND is_primary = 1 LIMIT 1");
    $query->bindParam(":voiture_id", $voiture_id);
    $query->execute();
    return $query->fetch(PDO::FETCH_ASSOC);
    }
    //recuperer un image avec son id 
    public function getImageById($id){
        $query = $this->Conx_DataBase->prepare("SELECT * FROM vehicule_images WHERE id = :id");
        $query->bindParam(":id", $id);
        $query->execute();
        return $query->fetch(PDO::FETCH_ASSOC);
    }

    // Récupérer toutes les images d'une voiture, avec la principale en premier
    public function getImagesForVoitureWithPrimaryFirst($voiture_id) {
        $query = $this->Conx_DataBase->prepare(
            "SELECT * FROM vehicule_images 
             WHERE voiture_id = :voiture_id 
             ORDER BY is_primary DESC, sort_order ASC"
        );
        $query->bindParam(":voiture_id", $voiture_id);
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
