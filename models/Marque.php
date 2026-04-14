<?php
require_once dirname(__DIR__) . '/config/Database.php';

class Marque extends Database 
{
    private $Conx_DataBase;
    
    public function __construct(){
        $this->Conx_DataBase = $this->connect_Db();
    }
    
    //pour recuperer tous les marques
    public function getAllMarques()
    {
        $query = $this->Conx_DataBase->prepare("SELECT * FROM marques ORDER BY nom");
        $query->execute();
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    //recuperer une marque par son id
    public function getMarqueId($id_marque){
        $query = $this->Conx_DataBase->prepare("SELECT * FROM marques WHERE id_marque = :id_marque");
        $query->bindParam(":id_marque", $id_marque);
        $query->execute();
       return $query->fetch(PDO::FETCH_ASSOC); 
    }
    
    // VÉRIFIER SI LA MARQUE A DES VOITURES ASSOCIÉES
    public function hasAssociatedCars($id_marque) {
        $query = $this->Conx_DataBase->prepare(
            "SELECT COUNT(*) as count FROM voitures WHERE marque_id = :id_marque"
        );
        $query->bindParam(":id_marque", $id_marque);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }
    
    // COMPTER LE NOMBRE DE VOITURES ASSOCIÉES
    public function countAssociatedCars($id_marque) {
        $query = $this->Conx_DataBase->prepare(
            "SELECT COUNT(*) as count FROM voitures WHERE marque_id = :id_marque"
        );
        $query->bindParam(":id_marque", $id_marque);
        $query->execute();
        $result = $query->fetch(PDO::FETCH_ASSOC);
        return $result['count'];
    }
    
    //pour ajouter une marque 
    public function AjouterMarque($nom, $logo = null){
        $query = $this->Conx_DataBase->prepare("INSERT INTO marques(nom, logo) VALUES(:nom, :logo)");
        $query->bindParam(":nom", $nom);
        $query->bindParam(":logo", $logo);
        try {
            $query->execute();
            return $this->Conx_DataBase->lastInsertId(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
    
    //modifier une marque 
    public function ModifierMarque($id_marque, $nom, $logo = null){
        $query = $this->Conx_DataBase->prepare(
            "UPDATE marques SET nom = :nom, logo = :logo WHERE id_marque = :id_marque"
        );
        $query->bindParam(":id_marque", $id_marque);
        $query->bindParam(":nom", $nom);
        $query->bindParam(":logo", $logo);

        try {
            $query->execute();
            return $query->rowCount(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }

    //supprimer une marque 
    public function SupprimerMarque($id_marque){
        
        if ($this->hasAssociatedCars($id_marque)) {
            return "Impossible de supprimer : cette marque est associée à des voitures";
        }
        
        $query = $this->Conx_DataBase->prepare("DELETE FROM marques WHERE id_marque = :id_marque");
        $query->bindParam(":id_marque", $id_marque);
        try {
            $query->execute();
            return $query->rowCount(); 
        } catch (PDOException $e) {
            return "Erreur : " . $e->getMessage();
        }
    }
}