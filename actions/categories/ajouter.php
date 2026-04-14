<?php
// actions/categories/ajouter.php
session_start();
require_once "../../controllers/CategoryController.php";


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../add.php");
    exit;
}

$controller = new CategoryController();

$controller->ajouter();
?>