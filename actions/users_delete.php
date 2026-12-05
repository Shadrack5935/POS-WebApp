<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole(['admin']);
$user = currentUser();

$id = (int)($_GET['id'] ?? 0);
if ($id == $user['user_pk']) {
    flash('error', 'You cannot delete your own account while logged in.');
    redirect('../users_list.php');
}

$stmt = getDB()->prepare("SELECT username FROM users WHERE user_pk = ?");
$stmt->execute([$id]);
$target = $stmt->fetch();

if ($target) {
    getDB()->prepare("DELETE FROM users WHERE user_pk = ?")->execute([$id]);
    logActivity($user['username'], 'DELETE_USER', "Deleted user: {$target['username']} (ID $id)");
    flash('success', "User \"{$target['username']}\" deleted.");
} else {
    flash('error', 'User not found.');
}

redirect('../users_list.php');
