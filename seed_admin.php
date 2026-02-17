<?php
require_once __DIR__ . '/db.php';

$username = 'admin';
$password = 'admin123'; // CHANGE after login

$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ?');
$stmt->execute([$username]);
if ($stmt->fetch()) {
  echo 'Admin already exists.'; exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$pdo->prepare('INSERT INTO admins (username, pass_hash) VALUES (?,?)')->execute([$username, $hash]);

echo 'Admin created. Username: admin, Password: admin123 (change it).';
