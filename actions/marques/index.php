<?php
// actions/marques/index.php
session_start();
require_once "../../controllers/MarqueController.php";

$controller = new MarqueController();
$controller->index();
?>