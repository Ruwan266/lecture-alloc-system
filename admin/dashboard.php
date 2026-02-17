<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_role('admin');
$pdo = db();

/* Add lecturer */
if (isset($_POST['add_lecturer'])) {
  $name = trim($_POST['name'] ?? '');
  $pass = $_POST['password'] ?? '';
  if ($name && $pass) {
    try {
      $pdo->prepare('INSERT INTO lecturers (name, pass_hash) VALUES (?,?)')
          ->execute([$name, password_hash($pass, PASSWORD_DEFAULT)]);
      $msg = "Lecturer '$name' added.";
    } catch (PDOException $e) { $err = 'Lecturer name must be unique.'; }
  } else $err = 'Name and password required.';
}

/* Add hall */
if (isset($_POST['add_hall'])) {
  $hall = trim($_POST['hall_name'] ?? '');
  $cap = $_POST['capacity'] !== '' ? (int)$_POST['capacity'] : null;
  $type = trim($_POST['hall_type'] ?? '');
  if ($hall) {
    try {
      $pdo->prepare('INSERT INTO lecture_halls (name, capacity, hall_type) VALUES (?,?,?)')
          ->execute([$hall, $cap, $type ?: null]);
      $msg = "Hall '$hall' added.";
    } catch (PDOException $e) { $err = 'Hall name must be unique.'; }
  } else $err = 'Hall name required.';
}

/* Delete hall */
if (isset($_POST['delete_hall'])) {
  $id = (int)$_POST['hall_id'];
  try {
    $pdo->prepare('DELETE FROM lecture_halls WHERE id = ?')->execute([$id]);
    $msg = 'Hall removed.';
  } catch (PDOException $e) { $err = 'Hall in use by a scheduled lecture.'; }
}

$lecturers = $pdo->query('SELECT id,name,created_at FROM lecturers ORDER BY created_at DESC')->fetchAll();
$halls = $pdo->query('SELECT id,name,capacity,hall_type,created_at FROM lecture_halls ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - University Booking System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            animation: gradientShift 10s ease infinite;
            background-size: 200% 200%;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.6s ease-out;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .header-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .header h1 {
            font-size: 32px;
            color: #1f2937;
            margin: 0;
        }

        .header-subtitle {
            font-size: 14px;
            color: #6b7280;
            margin-top: 5px;
        }

        .logout-btn {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.4s ease-out;
            font-weight: 500;
        }

        @keyframes slideIn {
            from {
                transform: translateX(-100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(600px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 1280px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            animation: cardFadeIn 0.6s ease-out forwards;
            opacity: 0;
        }

        @keyframes cardFadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .card:nth-child(1) { animation-delay: 0.2s; }
        .card:nth-child(2) { animation-delay: 0.4s; }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f3f4f6;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 22px;
        }

        .card-header h2 {
            font-size: 24px;
            color: #1f2937;
            margin: 0;
        }

        /* Forms */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            font-weight: 600;
            color: #374151;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        input[type="text"],
        input[type="password"],
        input[type="number"] {
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: white;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        button:active {
            transform: translateY(0);
        }

        button.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            padding: 8px 16px;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
        }

        button.danger:hover {
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        /* Tables */
        .table-container {
            margin-top: 25px;
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        tbody tr {
            border-bottom: 1px solid #f3f4f6;
            transition: all 0.3s;
            animation: tableRowFadeIn 0.4s ease-out forwards;
            opacity: 0;
        }

        @keyframes tableRowFadeIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        tbody tr:nth-child(1) { animation-delay: 0.1s; }
        tbody tr:nth-child(2) { animation-delay: 0.2s; }
        tbody tr:nth-child(3) { animation-delay: 0.3s; }
        tbody tr:nth-child(4) { animation-delay: 0.4s; }
        tbody tr:nth-child(5) { animation-delay: 0.5s; }

        tbody tr:hover {
            background: #f9fafb;
            transform: scale(1.01);
        }

        td {
            padding: 14px 16px;
            color: #374151;
            font-size: 14px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            animation: cardFadeIn 0.6s ease-out forwards;
            opacity: 0;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            color: white;
        }

        .stat-icon.lecturers {
            background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);
        }

        .stat-icon.halls {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .stat-info h3 {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .stat-info .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #1f2937;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #9ca3af;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-state p {
            font-size: 16px;
        }

        /* Loading Animation */
        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-title">
                <div class="header-icon">
                    <i class="fas fa-university"></i>
                </div>
                <div>
                    <h1>Admin Dashboard</h1>
                    <div class="header-subtitle">University Classroom Booking System</div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($msg)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($err)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= htmlspecialchars($err) ?></span>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon lecturers">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Lecturers</h3>
                    <div class="stat-number"><?= count($lecturers) ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon halls">
                    <i class="fas fa-door-open"></i>
                </div>
                <div class="stat-info">
                    <h3>Lecture Halls</h3>
                    <div class="stat-number"><?= count($halls) ?></div>
                </div>
            </div>
        </div>

        <!-- Main Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Lecturers Card -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h2>Lecturer Management</h2>
                </div>

                <form method="post">
                    <input type="hidden" name="add_lecturer" value="1">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>
                                <i class="fas fa-user"></i>
                                Lecturer Name
                            </label>
                            <input type="text" name="name" required placeholder="Enter lecturer name">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <input type="password" name="password" required placeholder="Enter password">
                        </div>
                    </div>
                    <button type="submit">
                        <i class="fas fa-plus"></i>
                        Add Lecturer
                    </button>
                </form>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-user"></i> Name</th>
                                <th><i class="fas fa-calendar"></i> Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($lecturers) > 0): ?>
                                <?php foreach ($lecturers as $l): ?>
                                <tr>
                                    <td><?= htmlspecialchars($l['name']) ?></td>
                                    <td><?= htmlspecialchars($l['created_at']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2">
                                        <div class="empty-state">
                                            <i class="fas fa-users"></i>
                                            <p>No lecturers added yet</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Lecture Halls Card -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <h2>Lecture Hall Management</h2>
                </div>

                <form method="post">
                    <input type="hidden" name="add_hall" value="1">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>
                                <i class="fas fa-door-closed"></i>
                                Hall Name
                            </label>
                            <input type="text" name="hall_name" required placeholder="e.g., Hall A-101">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-users"></i>
                                Capacity
                            </label>
                            <input type="number" name="capacity" min="0" placeholder="Number of seats">
                        </div>
                        <div class="form-group">
                            <label>
                                <i class="fas fa-tag"></i>
                                Type
                            </label>
                            <input type="text" name="hall_type" placeholder="Lab / Theatre / etc.">
                        </div>
                    </div>
                    <button type="submit">
                        <i class="fas fa-plus"></i>
                        Add Hall
                    </button>
                </form>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-door-open"></i> Hall Name</th>
                                <th><i class="fas fa-users"></i> Capacity</th>
                                <th><i class="fas fa-tag"></i> Type</th>
                                <th><i class="fas fa-cog"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($halls) > 0): ?>
                                <?php foreach ($halls as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['name']) ?></td>
                                    <td><?= htmlspecialchars((string)$h['capacity']) ?: '-' ?></td>
                                    <td><?= htmlspecialchars((string)$h['hall_type']) ?: '-' ?></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('Are you sure you want to delete this hall?')" style="display: inline;">
                                            <input type="hidden" name="delete_hall" value="1">
                                            <input type="hidden" name="hall_id" value="<?= $h['id'] ?>">
                                            <button class="danger" type="submit">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <i class="fas fa-building"></i>
                                            <p>No lecture halls added yet</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>