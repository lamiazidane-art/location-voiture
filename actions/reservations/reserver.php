<?php
// actions/reservations/reserver.php
session_start();
require_once __DIR__ . '/../../controllers/ReservationController.php';

$controller = new ReservationController();
$controller->ajouter();
