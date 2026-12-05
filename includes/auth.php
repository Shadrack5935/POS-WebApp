<?php
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_pk']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . basePath() . 'login.php');
        exit;
    }
}

// Allow only the given roles (case-insensitive). Owner always has full access.
function requireRole($roles) {
    requireLogin();
    $roles = array_map('strtolower', (array)$roles);
    $current = strtolower($_SESSION['role']);
    if ($current === 'owner') return; // owner can access everything
    if (!in_array($current, $roles)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:40px;text-align:center;">
                <h2>Access denied</h2>
                <p>You do not have permission to view this page.</p>
                <a href="' . basePath() . 'index.php">Back to dashboard</a>
             </div>');
    }
}

// Works out the relative base path so links work regardless of subfolder depth
function basePath() {
    // Works out the app's URL folder automatically (e.g. "/webapp/" or "/"),
    // so redirects land in the right place whatever the folder is called.
    static $base = null;
    if ($base === null) {
        $docRoot = str_replace('\\', '/', rtrim(realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '', '/\\'));
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $rel = ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';
        $base = rtrim($rel, '/') . '/';
    }
    return $base;
}

function currentUser() {
    return [
        'user_pk'  => $_SESSION['user_pk']  ?? null,
        'username' => $_SESSION['username'] ?? null,
        'role'     => $_SESSION['role']     ?? null,
        'name'     => $_SESSION['name']     ?? null,
    ];
}
