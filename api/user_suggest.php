<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_role('lecturer');

$pdo = db();
$lecturer_id = (int)$_SESSION['lecturer_id'];
$q = trim($_GET['q'] ?? '');
$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;

header('Content-Type: application/json');

if ($q === '') { echo json_encode([]); exit; }

$sql = 'SELECT s.username
        FROM students s
        WHERE s.created_by_lecturer_id = ?
          AND s.username LIKE ?
          AND s.id NOT IN (SELECT gm.student_id FROM group_members gm WHERE gm.group_id = ?)
        ORDER BY s.username
        LIMIT 20';
$stmt = $pdo->prepare($sql);
$stmt->execute([$lecturer_id, $q.'%', $group_id ?: 0]);
$rows = $stmt->fetchAll();

echo json_encode(array_values($rows));
