<?php
require_once __DIR__ . '/includes/functions.php';
if (isLoggedIn()) {
    logActivity($_SESSION['username'], 'LOGOUT', 'User logged out.');
}
$_SESSION = [];
session_destroy();
redirect('login.php');
