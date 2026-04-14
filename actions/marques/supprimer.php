<?php
// actions/marques/supprimer.php
session_start();
require_once "../../controllers/MarqueController.php";

// Récupérer l'ID depuis l'URL ou le formulaire
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$controller = new MarqueController();

// Appel de la méthode supprimer
$controller->supprimer($id);
?>