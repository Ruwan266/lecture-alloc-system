<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_role('lecturer'); // only lecturers need this

$start = $_GET['start'] ?? '';
$end   = $_GET['end'] ?? '';
header('Content-Type: application/json');

if (!$start || !$end || strtotime($end) <= strtotime($start)) {
  echo json_encode([]); exit;
}

$pdo = db();
/* Return halls with no overlapping lecture: start < existing_end AND end > existing_start */
$sql = '
  SELECT h.id, h.name
  FROM lecture_halls h
  WHERE NOT EXISTS (
    SELECT 1 FROM lectures L
    WHERE L.hall_id = h.id
      AND L.start_datetime < ?
      AND L.end_datetime > ?
  )
  ORDER BY h.name';
$stmt = $pdo->prepare($sql);
$stmt->execute([$end, $start]);
echo json_encode($stmt->fetchAll());
