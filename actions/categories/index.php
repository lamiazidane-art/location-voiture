<?php
// actions/categories/index.php
session_start();
require_once "../../controllers/CategoryController.php";

$controller = new CategoryController();


$controller->index();
?>