<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Destroy session
session_unset();
session_destroy();

// Start new session for flash message
session_start();

redirect(APP_URL . '/auth/login.php?logout=1');
