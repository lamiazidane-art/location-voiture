<?php
// actions/categories/modifier.php
session_start();
require_once "../../controllers/CategoryController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION["error"] = "Méthode non autorisée";
    header("Location: ../edit.php?id=" . ($_GET['id'] ?? ''));
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION["error"] = "ID de catégorie invalide";
    header("Location: ../index.php");
    exit;
}

$controller = new CategoryController();
$controller->modifier($id);
?>