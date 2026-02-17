<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_role('lecturer');
$pdo = db();
$lecturer_id = (int)$_SESSION['lecturer_id'];
$lecturer_name = $_SESSION['lecturer_name'] ?? '';

/* Create group */
if (isset($_POST['create_group'])) {
  $gname = trim($_POST['group_name'] ?? '');
  if ($gname) {
    try {
      $pdo->prepare('INSERT INTO lecture_groups (name, lecturer_id) VALUES (?,?)')
          ->execute([$gname, $lecturer_id]);
      $msg = "Group '$gname' created.";
    } catch (PDOException $e) { $err = 'Group name must be unique for you.'; }
  } else $err = 'Group name required.';
}

/* Register student */
if (isset($_POST['register_student'])) {
  $uname = trim($_POST['username'] ?? '');
  $pass  = $_POST['password'] ?? '';
  if ($uname && $pass) {
    try {
      $pdo->prepare('INSERT INTO students (username, pass_hash, created_by_lecturer_id) VALUES (?,?,?)')
          ->execute([$uname, password_hash($pass, PASSWORD_DEFAULT), $lecturer_id]);
      $msg = "Student '$uname' registered.";
    } catch (PDOException $e) { $err = 'Username must be unique.'; }
  } else $err = 'Username and password required.';
}

/* Add student to group by username */
if (isset($_POST['add_to_group'])) {
  $target_group = (int)$_POST['group_id'];
  $username = trim($_POST['username'] ?? '');
  $gok = $pdo->prepare('SELECT id FROM lecture_groups WHERE id = ? AND lecturer_id = ?');
  $gok->execute([$target_group, $lecturer_id]);
  if ($gok->fetch()) {
    $st = $pdo->prepare('SELECT id FROM students WHERE username = ? AND created_by_lecturer_id = ?');
    $st->execute([$username, $lecturer_id]);
    if ($row = $st->fetch()) {
      try {
        $pdo->prepare('INSERT INTO group_members (group_id, student_id) VALUES (?,?)')->execute([$target_group, $row['id']]);
        $msg = "Added '$username' to group.";
      } catch (PDOException $e) { $err = 'Student already in group.'; }
    } else $err = 'No such student under your account.';
  } else $err = 'Invalid group.';
}

/* Schedule lecture */
if (isset($_POST['schedule_lecture'])) {
  $group_id = (int)$_POST['group_id'];
  $module   = trim($_POST['module_name'] ?? '');
  $hall_id  = (int)$_POST['hall_id'];
  $start    = $_POST['start_datetime'] ?? '';
  $end      = $_POST['end_datetime'] ?? '';

  $gok = $pdo->prepare('SELECT id FROM lecture_groups WHERE id = ? AND lecturer_id = ?');
  $gok->execute([$group_id, $lecturer_id]);
  if (!$gok->fetch()) { $err = 'Invalid group.'; }

  if (empty($err) && $module && $hall_id && $start && $end && (strtotime($end) > strtotime($start))) {
    $overlapSQL = 'SELECT COUNT(*) AS c FROM lectures WHERE start_datetime < ? AND end_datetime > ? AND %s = ?';

    $q = $pdo->prepare(sprintf($overlapSQL, 'hall_id'));
    $q->execute([$end, $start, $hall_id]);
    $hall_conflict = (int)$q->fetch()['c'] > 0;

    $q = $pdo->prepare(sprintf($overlapSQL, 'group_id'));
    $q->execute([$end, $start, $group_id]);
    $group_conflict = (int)$q->fetch()['c'] > 0;

    $q = $pdo->prepare(sprintf($overlapSQL, 'lecturer_id'));
    $q->execute([$end, $start, $lecturer_id]);
    $lect_conflict = (int)$q->fetch()['c'] > 0;

    if ($hall_conflict) $err = 'Selected hall is occupied in that time.';
    elseif ($group_conflict) $err = 'This group already has a lecture in that time.';
    elseif ($lect_conflict) $err = 'You already have a lecture in that time.';
    else {
      $pdo->prepare('INSERT INTO lectures (lecturer_id, lecturer_name, group_id, module_name, hall_id, start_datetime, end_datetime)
                     VALUES (?,?,?,?,?,?,?)')
          ->execute([$lecturer_id, $lecturer_name, $group_id, $module, $hall_id, $start, $end]);
      $msg = 'Lecture scheduled.';
    }
  } else if (empty($err)) { $err = 'Fill all fields with valid times.'; }
}

$groups = $pdo->prepare('SELECT id,name FROM lecture_groups WHERE lecturer_id = ? ORDER BY name');
$groups->execute([$lecturer_id]);
$groups = $groups->fetchAll();

$halls = $pdo->query('SELECT id,name FROM lecture_halls ORDER BY name')->fetchAll();

$myLectures = $pdo->prepare('
  SELECT L.id, G.name AS group_name, L.module_name, H.name AS hall_name, L.start_datetime, L.end_datetime
  FROM lectures L
  JOIN lecture_groups G ON G.id=L.group_id
  JOIN lecture_halls H ON H.id=L.hall_id
  WHERE L.lecturer_id = ?
  ORDER BY L.start_datetime DESC
');
$myLectures->execute([$lecturer_id]);
$myLectures = $myLectures->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard - <?= htmlspecialchars($lecturer_name) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        /* Background with overlay */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1920&h=1080&fit=crop') center/cover;
            z-index: -2;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.85) 0%, rgba(118, 75, 162, 0.85) 100%);
            z-index: -1;
            animation: gradientPulse 15s ease infinite;
        }

        @keyframes gradientPulse {
            0%, 100% { opacity: 0.85; }
            50% { opacity: 0.75; }
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Header */
        .header-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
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

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #fff 0%, #f0f0f0 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: #667eea;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .welcome-text h1 {
            color: white;
            font-size: 32px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            margin-bottom: 5px;
        }

        .welcome-text p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
        }

        .logout-btn {
            background: rgba(239, 68, 68, 0.9);
            backdrop-filter: blur(10px);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .logout-btn:hover {
            background: rgba(220, 38, 38, 0.95);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.4);
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.4s ease-out;
            font-weight: 500;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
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
            background: rgba(209, 250, 229, 0.95);
            color: #065f46;
        }

        .alert-error {
            background: rgba(254, 226, 226, 0.95);
            color: #991b1b;
        }

        /* Navigation Tabs */
        .nav-tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            animation: slideUp 0.6s ease-out 0.2s both;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .nav-tabs button {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 14px 24px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-tabs button:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .nav-tabs button.active {
            background: rgba(255, 255, 255, 0.95);
            color: #667eea;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }

        /* Glass Card */
        .glass-card {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
            display: none;
            animation: cardFadeIn 0.5s ease-out forwards;
        }

        .glass-card.active {
            display: block;
        }

        @keyframes cardFadeIn {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .glass-card h2 {
            color: white;
            font-size: 26px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .glass-card h3 {
            color: white;
            font-size: 20px;
            margin: 25px 0 15px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        /* Form Elements */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        label {
            color: white;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }

        input[type="text"],
        input[type="password"],
        input[type="number"],
        input[type="datetime-local"],
        select {
            padding: 14px 16px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.95);
            color: #1f2937;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: white;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.2);
            background: white;
        }

        button[type="submit"],
        .btn-primary {
            background: rgba(255, 255, 255, 0.95);
            color: #667eea;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        button[type="submit"]:hover,
        .btn-primary:hover {
            background: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
        }

        /* Tables */
        .table-container {
            margin-top: 25px;
            overflow-x: auto;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: rgba(255, 255, 255, 0.15);
        }

        th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: white;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }

        tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
        }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        td {
            padding: 14px 16px;
            color: white;
            font-size: 14px;
        }

        /* Badge */
        .badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            display: inline-block;
            margin: 5px 5px 5px 0;
        }

        /* Groups List */
        .groups-list {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 15px;
        }

        .group-badge {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 10px 18px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: popIn 0.3s ease-out;
        }

        @keyframes popIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Suggestions */
        .suggestions {
            position: relative;
        }

        .suggestions-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            margin-top: 5px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .suggestions-list div {
            padding: 12px 16px;
            cursor: pointer;
            transition: background 0.2s;
            color: #1f2937;
        }

        .suggestions-list div:hover {
            background: #f3f4f6;
        }

        /* Info Badge */
        .info-badge {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            margin-top: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: rgba(255, 255, 255, 0.8);
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.6;
        }

        .empty-state p {
            font-size: 18px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .welcome-section {
                flex-direction: column;
            }

            .welcome-text h1 {
                font-size: 24px;
            }

            .nav-tabs {
                flex-direction: column;
            }

            .nav-tabs button {
                width: 100%;
                justify-content: center;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header-card">
            <div class="header-content">
                <div class="welcome-section">
                    <div class="avatar">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="welcome-text">
                        <h1>Welcome, <?= htmlspecialchars($lecturer_name) ?>!</h1>
                        <p><i class="fas fa-chalkboard-teacher"></i> Lecturer Dashboard</p>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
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

        <!-- Navigation Tabs -->
        <div class="nav-tabs">
            <button type="button" onclick="showTab('tab-students')" class="active" id="btn-students">
                <i class="fas fa-user-plus"></i> Register Students
            </button>
            <button type="button" onclick="showTab('tab-groups')" id="btn-groups">
                <i class="fas fa-users"></i> Create Groups
            </button>
            <button type="button" onclick="showTab('tab-members')" id="btn-members">
                <i class="fas fa-user-check"></i> Add to Groups
            </button>
            <button type="button" onclick="showTab('tab-schedule')" id="btn-schedule">
                <i class="fas fa-calendar-plus"></i> Schedule Lecture
            </button>
            <button type="button" onclick="showTab('tab-lectures')" id="btn-lectures">
                <i class="fas fa-list"></i> My Lectures
            </button>
        </div>

        <!-- Tab: Register Students -->
        <div id="tab-students" class="glass-card active">
            <h2><i class="fas fa-user-plus"></i> Register Student</h2>
            <form method="post">
                <input type="hidden" name="register_student" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username</label>
                        <input type="text" name="username" required placeholder="Enter username">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" required placeholder="Enter password">
                    </div>
                </div>
                <button type="submit">
                    <i class="fas fa-plus"></i>
                    Register Student
                </button>
            </form>
            <div class="info-badge">
                <i class="fas fa-info-circle"></i>
                <span>Usernames are unique across the system.</span>
            </div>
        </div>

        <!-- Tab: Create Groups -->
        <div id="tab-groups" class="glass-card">
            <h2><i class="fas fa-users"></i> Create Group</h2>
            <form method="post">
                <input type="hidden" name="create_group" value="1">
                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i> Group Name</label>
                    <input type="text" name="group_name" required placeholder="Enter group name">
                </div>
                <button type="submit" style="margin-top: 15px;">
                    <i class="fas fa-plus"></i>
                    Create Group
                </button>
            </form>

            <h3><i class="fas fa-list-ul"></i> My Groups</h3>
            <?php if (count($groups) > 0): ?>
                <div class="groups-list">
                    <?php foreach ($groups as $g): ?>
                        <div class="group-badge">
                            <i class="fas fa-users"></i>
                            <?= htmlspecialchars($g['name']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <p>No groups created yet</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Tab: Add Students to Groups -->
        <div id="tab-members" class="glass-card">
            <h2><i class="fas fa-user-check"></i> Add Student to Group</h2>
            <form method="post">
                <input type="hidden" name="add_to_group" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Select Group</label>
                        <select name="group_id" required>
                            <option value="">-- Select Group --</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Student Username</label>
                        <div class="suggestions">
                            <input type="text" id="username_suggest" name="username" autocomplete="off" required placeholder="Type to search...">
                            <div id="suggestions" class="suggestions-list" style="display:none"></div>
                        </div>
                    </div>
                </div>
                <button type="submit">
                    <i class="fas fa-plus"></i>
                    Add to Group
                </button>
            </form>
            <div class="info-badge">
                <i class="fas fa-info-circle"></i>
                <span>Suggestions show students you registered and not yet in the chosen group.</span>
            </div>
        </div>

        <!-- Tab: Schedule Lecture -->
        <div id="tab-schedule" class="glass-card">
            <h2><i class="fas fa-calendar-plus"></i> Schedule a Lecture</h2>
            <form method="post" id="scheduleForm">
                <input type="hidden" name="schedule_lecture" value="1">

                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-users"></i> Group</label>
                        <select name="group_id" id="group_id" required>
                            <option value="">-- Select Group --</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-book"></i> Module</label>
                        <input type="text" name="module_name" required placeholder="e.g., CS101 - Data Structures">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Start Date & Time</label>
                        <input type="datetime-local" name="start_datetime" id="start_dt" required>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> End Date & Time</label>
                        <input type="datetime-local" name="end_datetime" id="end_dt" required>
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label><i class="fas fa-door-open"></i> Available Hall</label>
                        <select name="hall_id" id="hall_select" required>
                            <option value="">Select time to load halls...</option>
                            <?php foreach ($halls as $h): ?>
                                <option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit">
                    <i class="fas fa-calendar-check"></i>
                    Schedule Lecture
                </button>
            </form>
            <div class="info-badge">
                <i class="fas fa-info-circle"></i>
                <span>Dropdown only shows halls free in the selected time. Server-side conflict checks still enforce no overlaps.</span>
            </div>
        </div>

        <!-- Tab: My Lectures -->
        <div id="tab-lectures" class="glass-card">
            <h2><i class="fas fa-list"></i> My Lectures</h2>
            <?php if (count($myLectures) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-users"></i> Group</th>
                                <th><i class="fas fa-book"></i> Module</th>
                                <th><i class="fas fa-door-open"></i> Hall</th>
                                <th><i class="fas fa-clock"></i> Start</th>
                                <th><i class="fas fa-clock"></i> End</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myLectures as $L): ?>
                            <tr>
                                <td><?= htmlspecialchars($L['group_name']) ?></td>
                                <td><?= htmlspecialchars($L['module_name']) ?></td>
                                <td><span class="badge"><?= htmlspecialchars($L['hall_name']) ?></span></td>
                                <td><?= htmlspecialchars($L['start_datetime']) ?></td>
                                <td><?= htmlspecialchars($L['end_datetime']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar"></i>
                    <p>No lectures scheduled yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function showTab(id) {
        // Hide all tabs
        document.querySelectorAll('.glass-card').forEach(el => {
            el.classList.remove('active');
        });
        
        // Remove active from all buttons
        document.querySelectorAll('.nav-tabs button').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Show selected tab
        document.getElementById(id).classList.add('active');
        
        // Activate button
        const btnId = 'btn-' + id.replace('tab-', '');
        document.getElementById(btnId).classList.add('active');
    }

    /* Username suggestions */
    const input = document.getElementById('username_suggest');
    const box = document.getElementById('suggestions');
    let timer = null;

    function fetchSuggestions() {
        const q = input.value.trim();
        const groupId = document.querySelector('select[name="group_id"]').value || '';
        if (!q) { 
            box.style.display = 'none'; 
            box.innerHTML = ''; 
            return; 
        }
        fetch('../api/user_suggest.php?q=' + encodeURIComponent(q) + '&group_id=' + encodeURIComponent(groupId))
            .then(r => r.json())
            .then(arr => {
                if (!Array.isArray(arr) || arr.length === 0) { 
                    box.style.display = 'none'; 
                    box.innerHTML = ''; 
                    return; 
                }
                box.innerHTML = arr.map(u => `<div data-u="${u.username}">${u.username}</div>`).join('');
                box.style.display = 'block';
            });
    }

    if (input) {
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(fetchSuggestions, 200);
        });
    }

    if (box) {
        box.addEventListener('click', (e) => {
            const el = e.target.closest('div[data-u]');
            if (!el) return;
            input.value = el.getAttribute('data-u');
            box.style.display = 'none';
        });
    }

    /* Available halls fetcher */
    function refreshHalls() {
        const start = document.getElementById('start_dt').value;
        const end = document.getElementById('end_dt').value;
        const sel = document.getElementById('hall_select');
        if (!start || !end) return;

        fetch('../api/available_halls.php?start=' + encodeURIComponent(start) + '&end=' + encodeURIComponent(end))
            .then(r => r.json())
            .then(arr => {
                sel.innerHTML = '<option value="">-- Select Available Hall --</option>';
                arr.forEach(h => {
                    const opt = document.createElement('option');
                    opt.value = h.id;
                    opt.textContent = h.name;
                    sel.appendChild(opt);
                });
                if (arr.length === 0) {
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = 'No halls available for this time';
                    sel.appendChild(opt);
                }
            });
    }

    ['start_dt', 'end_dt'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', refreshHalls);
        }
    });
    </script>
</body>
</html>