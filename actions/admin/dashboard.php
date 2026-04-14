<?php
// actions/admin/dashboard.php
session_start();
require_once __DIR__ . '/../../config/config.php';

redirect(SITE_URL . 'views/admin/dashboard.php');
