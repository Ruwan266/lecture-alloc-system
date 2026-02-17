<?php
session_start();

function require_role(string $role): void {
  if ($role === 'admin' && empty($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/login.php'); exit;
  }
  if ($role === 'lecturer' && empty($_SESSION['lecturer_id'])) {
    header('Location: ' . BASE_URL . '/lecturer/login.php'); exit;
  }
  if ($role === 'student' && empty($_SESSION['student_id'])) {
    header('Location: ' . BASE_URL . '/student/login.php'); exit;
  }
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
