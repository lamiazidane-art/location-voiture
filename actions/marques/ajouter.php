<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../controllers/MarqueController.php';
$controller = new MarqueController();
$controller->ajouter();