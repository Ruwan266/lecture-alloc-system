<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_role('student');
$pdo = db();
$sid = (int)$_SESSION['student_id'];
$uname = $_SESSION['student_username'] ?? '';

$stmt = $pdo->prepare('
  SELECT L.module_name, H.name AS hall, L.start_datetime, L.end_datetime, G.name AS gname, L.lecturer_name
  FROM group_members GM
  JOIN lectures L ON L.group_id = GM.group_id
  JOIN lecture_halls H ON H.id = L.hall_id
  JOIN lecture_groups G ON G.id = GM.group_id
  WHERE GM.student_id = ?
  ORDER BY L.start_datetime DESC
');
$stmt->execute([$sid]);
$rows = $stmt->fetchAll();

// Count upcoming lectures
$upcoming = array_filter($rows, function($r) {
    return strtotime($r['start_datetime']) > time();
});
$upcomingCount = count($upcoming);
$totalLectures = count($rows);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?= htmlspecialchars($uname) ?></title>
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
            background: url('https://images.unsplash.com/photo-1541339907198-e08756dedf3f?w=1920&h=1080&fit=crop') center/cover;
            z-index: -2;
        }

        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.85) 0%, rgba(147, 51, 234, 0.85) 100%);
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
            color: #3b82f6;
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
            display: flex;
            align-items: center;
            gap: 8px;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
            transition: all 0.3s;
            animation: cardSlideIn 0.6s ease-out forwards;
            opacity: 0;
        }

        @keyframes cardSlideIn {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .stat-card:nth-child(1) { animation-delay: 0.2s; }
        .stat-card:nth-child(2) { animation-delay: 0.3s; }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.2);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            color: white;
            flex-shrink: 0;
        }

        .stat-icon.upcoming {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .stat-icon.total {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .stat-info {
            flex: 1;
        }

        .stat-info h3 {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 8px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info .stat-number {
            font-size: 36px;
            font-weight: 700;
            color: white;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        /* Lectures Card */
        .lectures-card {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
            animation: cardFadeIn 0.6s ease-out 0.4s both;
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

        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid rgba(255, 255, 255, 0.2);
        }

        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.1) 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-header h2 {
            color: white;
            font-size: 28px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        /* Table */
        .table-container {
            overflow-x: auto;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: rgba(255, 255, 255, 0.15);
        }

        th {
            padding: 18px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: white;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
            white-space: nowrap;
        }

        tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
            animation: tableRowFadeIn 0.5s ease-out forwards;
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

        tbody tr:nth-child(1) { animation-delay: 0.5s; }
        tbody tr:nth-child(2) { animation-delay: 0.6s; }
        tbody tr:nth-child(3) { animation-delay: 0.7s; }
        tbody tr:nth-child(4) { animation-delay: 0.8s; }
        tbody tr:nth-child(5) { animation-delay: 0.9s; }
        tbody tr:nth-child(n+6) { animation-delay: 1s; }

        tbody tr:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: scale(1.01);
        }

        tbody tr.upcoming-lecture {
            background: rgba(16, 185, 129, 0.1);
        }

        tbody tr.past-lecture {
            opacity: 0.7;
        }

        td {
            padding: 16px 18px;
            color: white;
            font-size: 14px;
        }

        /* Badge */
        .badge {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-upcoming {
            background: rgba(16, 185, 129, 0.9);
            color: white;
        }

        .status-past {
            background: rgba(156, 163, 175, 0.9);
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            color: rgba(255, 255, 255, 0.9);
        }

        .empty-state i {
            font-size: 80px;
            margin-bottom: 25px;
            opacity: 0.6;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: white;
        }

        .empty-state p {
            font-size: 16px;
            opacity: 0.8;
        }

        /* Lecture Time Indicator */
        .time-indicator {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
        }

        .time-indicator.today {
            background: rgba(251, 191, 36, 0.2);
            color: #fbbf24;
        }

        .time-indicator.tomorrow {
            background: rgba(59, 130, 246, 0.2);
            color: #60a5fa;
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

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table-container {
                font-size: 12px;
            }

            th, td {
                padding: 12px 10px;
            }

            .card-header h2 {
                font-size: 22px;
            }
        }

        /* Scrollbar Styling */
        .table-container::-webkit-scrollbar {
            height: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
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
                        <h1>Welcome, <?= htmlspecialchars($uname) ?>!</h1>
                        <p>
                            <i class="fas fa-graduation-cap"></i>
                            Student Dashboard
                        </p>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon upcoming">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3>Upcoming Lectures</h3>
                    <div class="stat-number"><?= $upcomingCount ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-book-open"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Lectures</h3>
                    <div class="stat-number"><?= $totalLectures ?></div>
                </div>
            </div>
        </div>

        <!-- Lectures Table -->
        <div class="lectures-card">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-list"></i>
                </div>
                <h2>My Lectures</h2>
            </div>

            <?php if (count($rows) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th><i class="fas fa-users"></i> Group</th>
                                <th><i class="fas fa-book"></i> Module</th>
                                <th><i class="fas fa-door-open"></i> Hall</th>
                                <th><i class="fas fa-calendar"></i> Date</th>
                                <th><i class="fas fa-clock"></i> Start Time</th>
                                <th><i class="fas fa-clock"></i> End Time</th>
                                <th><i class="fas fa-chalkboard-teacher"></i> Lecturer</th>
                                <th><i class="fas fa-info-circle"></i> Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r): 
                                $startTime = strtotime($r['start_datetime']);
                                $isUpcoming = $startTime > time();
                                $rowClass = $isUpcoming ? 'upcoming-lecture' : 'past-lecture';
                                
                                // Format date and time
                                $date = date('M d, Y', $startTime);
                                $startTimeFormatted = date('h:i A', $startTime);
                                $endTimeFormatted = date('h:i A', strtotime($r['end_datetime']));
                                
                                // Check if today or tomorrow
                                $today = date('Y-m-d');
                                $tomorrow = date('Y-m-d', strtotime('+1 day'));
                                $lectureDate = date('Y-m-d', $startTime);
                                
                                $timeIndicator = '';
                                if ($lectureDate == $today) {
                                    $timeIndicator = '<span class="time-indicator today"><i class="fas fa-star"></i> Today</span>';
                                } elseif ($lectureDate == $tomorrow) {
                                    $timeIndicator = '<span class="time-indicator tomorrow"><i class="fas fa-arrow-right"></i> Tomorrow</span>';
                                }
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td><?= htmlspecialchars($r['gname']) ?></td>
                                <td><strong><?= htmlspecialchars($r['module_name']) ?></strong></td>
                                <td>
                                    <span class="badge">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?= htmlspecialchars($r['hall']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $date ?>
                                    <?= $timeIndicator ?>
                                </td>
                                <td><?= $startTimeFormatted ?></td>
                                <td><?= $endTimeFormatted ?></td>
                                <td><?= htmlspecialchars($r['lecturer_name']) ?></td>
                                <td>
                                    <?php if ($isUpcoming): ?>
                                        <span class="status-badge status-upcoming">
                                            <i class="fas fa-arrow-up"></i> Upcoming
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-past">
                                            <i class="fas fa-check"></i> Completed
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Lectures Scheduled</h3>
                    <p>You don't have any lectures scheduled yet. Check back later!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>