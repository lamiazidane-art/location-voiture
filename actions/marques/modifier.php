
<?php

session_start();
require_once "../../controllers/MarqueController.php";

// Récupérer l'ID depuis l'URL (ex: edit.php?id=5)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$controller = new MarqueController();

// Transmettre l'ID au contrôleur
$controller->modifier($id);
?>