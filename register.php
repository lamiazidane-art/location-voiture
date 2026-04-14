<?php
session_start();
require_once __DIR__ . '/config/config.php';
redirect(SITE_URL . 'actions/auth/register.php');
