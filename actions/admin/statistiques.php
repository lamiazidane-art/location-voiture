<?php
// actions/admin/statistiques.php
session_start();
require_once __DIR__ . '/../../config/config.php';

redirect(SITE_URL . 'views/admin/statistiques/index.php');
