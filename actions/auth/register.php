<?php
// actions/auth/register.php
session_start();
require_once __DIR__ . '/../../config/config.php';

redirect(SITE_URL . 'views/auth/register.php');
