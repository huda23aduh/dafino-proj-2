<?php
include 'config.php';
include 'functions.php'; // Include functions.php for logActivity, formatBytes, getFolderSize, etc.

session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUserId = $_SESSION['user_id'];

// --- Fetch Summary Statistics ---
// Total Active Users (assuming 'active' means having a record in the users table)
$stmt = $conn->prepare("SELECT COUNT(id) AS total_users FROM users");
$stmt->execute();
$result = $stmt->get_result();
$totalUsers = $result->fetch_assoc()['total_users'];
$stmt->close();

// Total Public Files (assuming 'public' files have folder_id = NULL or a specific public folder ID)
// For simplicity, let's count files in the root folder (folder_id IS NULL) as potentially 'public' or easily shareable.
// You might need to adjust this logic based on how you define 'public' files.
$stmt = $conn->prepare("SELECT COUNT(id) AS total_public_files FROM files WHERE folder_id IS NULL");
$stmt->execute();
$result = $stmt->get_result();
$totalPublicFiles = $result->fetch_assoc()['total_public_files'];
$stmt->close();

// Total Storage Used (from all files)
$totalStorageGB = 500; // Example: total storage capacity 500 GB
$usedStorageBytes = 0;
$stmt = $conn->prepare("SELECT SUM(file_size) as total_size FROM files");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
if ($row['total_size']) {
    $usedStorageBytes = $row['total_size'];
}
$stmt->close();
$usedStorageGB = $usedStorageBytes / (1024 * 1024 * 1024);
$usedPercentage = ($totalStorageGB > 0) ? ($usedStorageGB / $totalStorageGB) * 100 : 0;
if ($usedPercentage > 100) $usedPercentage = 100;

// Weekly Activity (last 7 days)
$stmt = $conn->prepare("SELECT COUNT(id) AS weekly_activities FROM activities WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute();
$result = $stmt->get_result();
$weeklyActivities = $result->fetch_assoc()['weekly_activities'];
$stmt->close();

// --- Fetch Member List ---
$members = [];
$stmt = $conn->prepare("SELECT id, username, email, full_name, last_active, last_login FROM users WHERE is_member = 1 ORDER BY username ASC");
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Get public files count (optional - remove if not needed)
    $publicFilesCount = 0;
    if ($stmtFiles = $conn->prepare("SELECT COUNT(id) AS public_files_count FROM files WHERE folder_id IS NULL AND user_id = ?")) {
        $stmtFiles->bind_param("i", $row['id']);
        $stmtFiles->execute();
        $resultFiles = $stmtFiles->get_result();
        $fileData = $resultFiles->fetch_assoc();
        $publicFilesCount = $fileData['public_files_count'] ?? 0;
        $stmtFiles->close();
    }

    // Online status check
    $isOnline = (strtotime($row['last_active']) > strtotime('-15 minutes'));

    $members[] = [
        'id' => $row['id'],
        'username' => $row['username'],
        'full_name' => $row['full_name'],
        'email' => $row['email'],
        'last_active' => $row['last_active'],
        'last_login' => $row['last_login'],
        'is_online' => $isOnline
    ];
}

$stmt->close();

// Debug: Uncomment to verify
// echo "<pre>"; print_r($members); echo "</pre>";

// --- Fetch Activity Distribution (for Pie Chart) ---
$activityDistribution = [];
$stmt = $conn->prepare("SELECT activity_type, COUNT(id) as count FROM activities GROUP BY activity_type");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $activityDistribution[$row['activity_type']] = $row['count'];
}
$stmt->close();

// --- Fetch Top Members by Public Files (for Bar Chart) ---
$topMembersPublicFiles = [];
$stmt = $conn->prepare("
    SELECT u.username, COUNT(f.id) AS public_files_count
    FROM users u
    JOIN files f ON u.id = f.user_id
    WHERE f.folder_id IS NULL
    GROUP BY u.username
    ORDER BY public_files_count DESC
    LIMIT 5
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $topMembersPublicFiles[] = $row;
}
$stmt->close();

// --- Fetch Daily Activity (for Line Chart) ---
$dailyActivities = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dailyActivities[$date] = 0;
}
$stmt = $conn->prepare("SELECT DATE(timestamp) as activity_date, COUNT(id) as count FROM activities WHERE timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY activity_date ORDER BY activity_date ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $dailyActivities[$row['activity_date']] = $row['count'];
}
$stmt->close();

// --- Fetch Recent Activities ---
$recentActivities = [];
$stmt = $conn->prepare("
    SELECT a.activity_type, a.description, u.username, a.timestamp
    FROM activities a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.timestamp DESC
    LIMIT 10
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recentActivities[] = $row;
}
$stmt->close();

// --- Fetch Current User's Mini Profile ---
$currentUserProfile = [];
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();
$currentUserProfile['username'] = $result->fetch_assoc()['username'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(id) AS total_files FROM files WHERE user_id = ?");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$currentUserProfile['total_files'] = $data['total_files'];
// MODIFIKASI: Samakan 'storage_used' dengan 'usedStorageBytes' global
$currentUserProfile['storage_used'] = formatBytes($usedStorageBytes);
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(id) AS public_files FROM files WHERE user_id = ? AND folder_id IS NULL");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();
$currentUserProfile['public_files'] = $result->fetch_assoc()['public_files'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(id) AS weekly_activities FROM activities WHERE user_id = ? AND timestamp >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();
$currentUserProfile['weekly_activities'] = $result->fetch_assoc()['weekly_activities'];
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dafino Cloud Storage - Members Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Metro Design (Modern UI) & Windows 7 Animations */
        :root {
            --metro-blue: #0078D7; /* Windows 10/Metro accent blue */
            --metro-dark-blue: #0056b3;
            --metro-light-gray: #E1E1E1;
            --metro-medium-gray: #C8C8C8;
            --metro-dark-gray: #666666;
            --metro-text-color: #333333;
            --metro-bg-color: #F0F0F0;
            --metro-sidebar-bg: #2D2D30; /* Darker sidebar for contrast */
            --metro-sidebar-text: #F0F0F0;
            --metro-success: #4CAF50;
            --metro-error: #E81123; /* Windows 10 error red */
            --metro-warning: #FF8C00; /* Windows 10 warning orange */
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            display: flex;
            height: 100vh;
            background-color: var(--metro-bg-color);
            color: var(--metro-text-color);
            overflow: hidden; /* Prevent body scroll, main-content handles it */
        }

        /* Sidebar */
        .sidebar {
            width: 250px; /* Wider sidebar for Metro feel */
            background-color: var(--metro-sidebar-bg);
            color: var(--metro-sidebar-text);
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            box-shadow: 3px 0 8px rgba(0,0,0,0.2); /* More pronounced shadow */
            transition: width 0.3s ease-in-out;
        }

        .sidebar-header {
            padding: 0 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center; /* Center logo */
        }

        .sidebar-header img {
            width: 150px; /* Larger logo */
            height: auto;
            display: block;
        }

        .sidebar-header h2 {
            margin: 0;
            font-size: 1.8em;
            color: var(--metro-sidebar-text);
            font-weight: 300; /* Lighter font weight */
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }

        .sidebar-menu li {
            margin-bottom: 5px; /* Closer spacing */
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px; /* More padding */
            color: var(--metro-sidebar-text);
            text-decoration: none;
            font-size: 1.1em;
            transition: background-color 0.2s ease-out, color 0.2s ease-out;
            border-left: 5px solid transparent; /* For active state */
        }

        .sidebar-menu a i {
            margin-right: 15px;
            font-size: 1.4em;
            width: 25px; /* Fixed width for icons */
            text-align: center;
        }

        .sidebar-menu a:hover {
            background-color: rgba(255,255,255,0.1); /* Subtle hover */
            color: #FFFFFF;
        }

        .sidebar-menu a.active {
            background-color: var(--metro-blue); /* Metro accent color */
            border-left: 5px solid var(--metro-blue);
            color: #FFFFFF;
            font-weight: 600;
        }

        /* Storage Info */
        .storage-info {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            font-size: 0.9em;
        }

        .storage-info h4 {
            margin-top: 0;
            margin-bottom: 15px;
            color: var(--metro-sidebar-text);
            font-weight: 400;
        }

        .progress-bar-container {
            width: 100%;
            background-color: rgba(255,255,255,0.2);
            border-radius: 5px;
            height: 8px;
            margin-bottom: 10px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background-color: var(--metro-success); /* Green for progress */
            border-radius: 5px;
            transition: width 0.5s ease-in-out;
        }

        .storage-text {
            font-size: 0.9em;
            color: var(--metro-light-gray);
        }

        /* Main Content */
        .main-content {
            flex-grow: 1;
            padding: 30px;
            display: flex;
            flex-direction: column;
            overflow-y: auto; /* Enable scrolling for content */
            background-color: #FFFFFF; /* White background for content area */
            border-radius: 8px;
            margin: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .header-main {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--metro-light-gray);
            position: sticky; /* Make header sticky */
            top: -30px; /* Adjust to hide padding, but keep border-bottom visible */
            background-color: #FFFFFF; /* Full background color */
            z-index: 100; /* Ensure it stays on top */
            padding-top: 30px; /* Add padding back for content below sticky header */
            margin-top: -30px; /* Pull header up to compensate for padding-top */
        }

        .header-main h1 {
            margin: 0;
            color: var(--metro-text-color);
            font-size: 2.5em;
            font-weight: 300;
        }

        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background-color: var(--metro-blue);
            color: #FFFFFF;
            padding: 25px;
            border-radius: 5px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out;
            animation: fadeIn 0.5s ease-out forwards;
            opacity: 0;
        }
        .card:nth-child(1) { animation-delay: 0.1s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.3s; }
        .card:nth-child(4) { animation-delay: 0.4s; }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.2);
        }

        .card h3 {
            margin: 0 0 10px 0;
            font-size: 1.1em;
            font-weight: 400;
            opacity: 0.8;
        }

        .card p {
            margin: 0;
            font-size: 2.2em;
            font-weight: 600;
        }

        .card.green { background-color: var(--metro-success); }
        .card.orange { background-color: var(--metro-warning); }
        .card.red { background-color: var(--metro-error); }

        /* Member Table */
        .section-title {
            font-size: 1.8em;
            font-weight: 300;
            color: var(--metro-text-color);
            margin-bottom: 20px;
            border-bottom: 1px solid var(--metro-light-gray);
            padding-bottom: 10px;
            animation: slideInFromLeft 0.5s ease-out forwards;
            opacity: 0;
            animation-delay: 0.5s;
        }

        .member-table-container {
            background-color: #FFFFFF;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow-x: auto;
            margin-bottom: 30px;
            animation: fadeIn 0.6s ease-out forwards;
            opacity: 0;
            animation-delay: 0.6s;
        }

        .member-table {
            width: 100%;
            border-collapse: collapse;
        }

        .member-table th, .member-table td {
            text-align: left;
            padding: 15px 20px;
            border-bottom: 1px solid var(--metro-light-gray);
            font-size: 0.95em;
        }

        .member-table th {
            background-color: var(--metro-bg-color);
            color: var(--metro-dark-gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85em;
        }

        .member-table tbody tr:hover {
            background-color: var(--metro-light-gray);
        }

        .member-table .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
            vertical-align: middle;
            border: 2px solid var(--metro-medium-gray);
        }

        .member-table .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
            vertical-align: middle;
        }

        .member-table .status-indicator.online { background-color: var(--metro-success); }
        .member-table .status-indicator.offline { background-color: var(--metro-error); }

        .member-table a {
            color: var(--metro-blue);
            text-decoration: none;
            transition: color 0.2s ease-out;
        }
        .member-table a:hover {
            text-decoration: underline;
            color: var(--metro-dark-blue);
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .chart-card {
            background-color: #FFFFFF;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            animation: fadeIn 0.7s ease-out forwards;
            opacity: 0;
        }
        .chart-card:nth-child(1) { animation-delay: 0.7s; }
        .chart-card:nth-child(2) { animation-delay: 0.8s; }
        .chart-card:nth-child(3) { animation-delay: 0.9s; }

        .chart-card h4 {
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 1.4em;
            font-weight: 400;
            color: var(--metro-text-color);
            border-bottom: 1px solid var(--metro-light-gray);
            padding-bottom: 10px;
        }

        /* Recent Activities & Mini Profile Section */
        .bottom-section {
            display: grid;
            grid-template-columns: 1fr 1fr; /* Two columns, equal width */
            gap: 30px;
            margin-bottom: 30px;
        }

        /* Recent Activities */
        .recent-activities {
            background-color: #FFFFFF;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            animation: fadeIn 1.0s ease-out forwards;
            opacity: 0;
            overflow-y: auto; /* Add scrollbar */
            max-height: 400px; /* Max height for scrollbar */
        }

        .recent-activities ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .recent-activities li {
            padding: 12px 0;
            border-bottom: 1px solid var(--metro-light-gray);
            font-size: 0.95em;
            color: var(--metro-text-color);
            display: flex;
            align-items: center;
            white-space: nowrap; /* Prevent text wrapping */
            overflow: hidden; /* Hide overflow */
            text-overflow: ellipsis; /* Add ellipsis for long text */
        }

        .recent-activities li:last-child {
            border-bottom: none;
        }

        .recent-activities li i {
            margin-right: 10px;
            color: var(--metro-blue);
            font-size: 1.1em;
            width: 20px;
            text-align: center;
            flex-shrink: 0; /* Prevent icon from shrinking */
        }

        .recent-activities li .activity-text {
            flex-grow: 1; /* Allow text to take available space */
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .recent-activities li .timestamp {
            font-size: 0.85em;
            color: var(--metro-dark-gray);
            margin-left: auto;
            flex-shrink: 0; /* Prevent timestamp from shrinking */
        }

        /* Mini Profile */
        .mini-profile {
            background-color: #FFFFFF;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            animation: fadeIn 1.1s ease-out forwards;
            opacity: 0;
            /* Adjust height to match recent activities if needed, or let content define */
        }

        .mini-profile h4 {
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 1.4em;
            font-weight: 400;
            color: var(--metro-text-color);
            border-bottom: 1px solid var(--metro-light-gray);
            padding-bottom: 10px;
        }

        .mini-profile p {
            margin: 8px 0;
            font-size: 1em;
            color: var(--metro-text-color);
        }

        .mini-profile p strong {
            color: var(--metro-blue);
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInFromLeft {
            from { opacity: 0; transform: translateX(-50px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .bottom-section {
                grid-template-columns: 1fr; /* Stack on smaller screens */
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin: 10px;
                padding: 15px;
            }
            .dashboard-cards {
                grid-template-columns: 1fr;
            }
            .charts-section {
                grid-template-columns: 1fr;
            }
            .sidebar {
                width: 200px;
            }
            .sidebar-menu a {
                padding: 10px 15px;
                font-size: 1em;
            }
            .header-main h1 {
                font-size: 2em;
            }
            .section-title {
                font-size: 1.5em;
            }
        }

        /* Modal Styles (Pop-up CRUD) */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.6); /* Darker overlay */
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease-out;
        }

        .modal.show {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background-color: #FFFFFF;
            padding: 30px;
            border-radius: 5px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            width: 90%;
            max-width: 550px; /* Slightly larger modals */
            position: relative;
            transform: translateY(-20px); /* Initial position for animation */
            opacity: 0;
            transition: transform 0.3s ease-out, opacity 0.3s ease-out;
        }

        .modal.show .modal-content {
            transform: translateY(0);
            opacity: 1;
        }

        .close-button {
            color: var(--metro-dark-gray);
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 30px;
            font-weight: normal;
            cursor: pointer;
            transition: color 0.2s ease-out;
        }

        .close-button:hover,
        .close-button:focus {
            color: var(--metro-error);
        }

        .modal h2 {
            margin-top: 0;
            margin-bottom: 25px;
            color: var(--metro-text-color);
            font-size: 2em;
            font-weight: 300;
            border-bottom: 1px solid var(--metro-light-gray);
            padding-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="img/logo.png" alt="Dafino Logo">
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fas fa-folder"></i> My Drive</a></li>
            <li><a href="summary.php"><i class="fas fa-chart-line"></i> Summary</a></li>
            <li><a href="members.php" class="active"><i class="fas fa-users"></i> Members</a></li>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
        <div class="storage-info">
            <h4>Storage</h4>
            <div class="progress-bar-container">
                <div class="progress-bar" style="width: <?php echo round($usedPercentage, 2); ?>%;"></div>
            </div>
            <p class="storage-text"><?php echo formatBytes($usedStorageBytes); ?> of <?php echo formatBytes($totalStorageGB * 1024 * 1024 * 1024); ?> used</p>
        </div>
    </div>

    <div class="main-content">
        <div class="header-main">
            <h1>Members Dashboard</h1>
        </div>

        <!-- Summary Statistics Cards -->
        <div class="dashboard-cards">
            <div class="card">
                <h3>Total Members</h3>
                <p><?php echo $totalUsers; ?> Active Users</p>
            </div>
            <div class="card green">
                <h3>Public Files</h3>
                <p><?php echo $totalPublicFiles; ?> Available</p>
            </div>
            <div class="card orange">
                <h3>Total Storage Used</h3>
                <p><?php echo formatBytes($usedStorageBytes); ?> / <?php echo formatBytes($totalStorageGB * 1024 * 1024 * 1024); ?></p>
            </div>
            <div class="card red">
                <h3>Weekly Activities</h3>
                <p><?php echo $weeklyActivities; ?> Activities</p>
            </div>
        </div>

        <!-- Member List Table -->
        <h2 class="section-title">Member List</h2>
        <div>
        <table class="member-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Last Login Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($members)): ?>
                    <?php foreach ($members as $index => $member): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= htmlspecialchars($member['full_name']) ?></td>
                            <td><?= htmlspecialchars($member['username']) ?></td>
                            <td><?= htmlspecialchars($member['email']) ?></td>
                            <td>
                                <?= !empty($member['last_login']) ? date('Y-m-d H:i:s', strtotime($member['last_login'])) : 'Never logged in' ?>
                            </td>
                            <td>
                                <span class="status-indicator <?= $member['is_online'] ? 'online' : 'offline' ?>"></span>
                                <?= $member['is_online'] ? 'Online' : 'Offline' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No members found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <!-- Charts Section -->
        <h2 class="section-title">Activity Overview</h2>
        <div class="charts-section">
            <div class="chart-card">
                <h4>Activity Distribution</h4>
                <canvas id="activityDistributionChart"></canvas>
            </div>
            <div class="chart-card">
                <h4>Top Members by Public Files</h4>
                <canvas id="topMembersPublicFilesChart"></canvas>
            </div>
            <div class="chart-card">
                <h4>Daily Activity Trend</h4>
                <canvas id="dailyActivityChart"></canvas>
            </div>
        </div>

        <!-- Recent Activities and Mini Profile Section -->
        <h2 class="section-title">User Activity & Profile</h2>
        <div class="bottom-section">
            <!-- Recent Activities -->
            <div class="recent-activities">
                <h4>Recent Activities</h4>
                <ul>
                    <?php foreach ($recentActivities as $activity): ?>
                        <li>
                            <?php
                                $icon = 'fas fa-info-circle';
                                switch ($activity['activity_type']) {
                                    case 'upload_file': $icon = 'fas fa-upload'; break;
                                    case 'delete_file': $icon = 'fas fa-trash'; break;
                                    case 'delete_folder': $icon = 'fas fa-trash'; break;
                                    case 'rename_file': $icon = 'fas fa-pen'; break;
                                    case 'rename_folder': $icon = 'fas fa-pen'; break;
                                    case 'create_folder': $icon = 'fas fa-folder-plus'; break;
                                    case 'archive': $icon = 'fas fa-archive'; break;
                                    case 'download': $icon = 'fas fa-download'; break;
                                    case 'login': $icon = 'fas fa-sign-in-alt'; break;
                                    case 'share_link': $icon = 'fas fa-share-alt'; break;
                                }
                            ?>
                            <i class="<?php echo $icon; ?>"></i>
                            <span class="activity-text"><strong><?php echo htmlspecialchars($activity['username']); ?></strong> <?php echo htmlspecialchars($activity['description']); ?></span>
                            <span class="timestamp"><?php echo time_elapsed_string($activity['timestamp']); ?> ago</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Mini Profile for Current User -->
            <div class="mini-profile">
                <h4>My Mini Profile</h4>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($currentUserProfile['username']); ?></p>
                <p><strong>Total Files:</strong> <?php echo $currentUserProfile['total_files']; ?></p>
                <p><strong>Public Files:</strong> <?php echo $currentUserProfile['public_files']; ?></p>
                <p><strong>Storage Used:</strong> <?php echo $currentUserProfile['storage_used']; ?></p>
                <p><strong>Weekly Activities:</strong> <?php echo $currentUserProfile['weekly_activities']; ?></p>
            </div>
        </div>

    </div>

    <!-- Member Detail Modal (Hidden by default) -->
    <div id="memberDetailModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2 id="memberDetailName"></h2>
            <div id="memberDetailContent">
                <!-- Content will be loaded here via AJAX -->
            </div>
        </div>
    </div>

    <script>
        // Function to open modal
        function openModal(modalElement) {
            modalElement.classList.add('show');
        }

        // Function to close modal
        function closeModal(modalElement) {
            modalElement.classList.remove('show');
        }

        // Close buttons for modals
        document.querySelectorAll('.close-button').forEach(button => {
            button.addEventListener('click', () => {
                closeModal(document.getElementById('memberDetailModal'));
            });
        });

        // Close modal when clicking outside content
        window.addEventListener('click', (event) => {
            const memberDetailModal = document.getElementById('memberDetailModal');
            if (event.target == memberDetailModal) {
                closeModal(memberDetailModal);
            }
        });

        // Function to show member detail
        async function showMemberDetail(memberId) {
            const memberDetailModal = document.getElementById('memberDetailModal');
            const memberDetailName = document.getElementById('memberDetailName');
            const memberDetailContent = document.getElementById('memberDetailContent');

            memberDetailName.textContent = 'Loading...';
            memberDetailContent.innerHTML = '<p>Loading member details...</p>';
            openModal(memberDetailModal);

            try {
                const response = await fetch('get_member_details.php?id=' + memberId);
                const data = await response.json();

                if (data.success) {
                    memberDetailName.textContent = htmlspecialchars(data.member.username) + "'s Profile";
                    let contentHtml = `
                        <p><strong>Total Public Files:</strong> ${data.member.total_public_files}</p>
                        <h4>Recent Public Files:</h4>
                        <ul>
                    `;
                    if (data.member.recent_public_files.length > 0) {
                        data.member.recent_public_files.forEach(file => {
                            contentHtml += `<li><i class="fas ${getFileIconClass(file.file_name)}"></i> ${htmlspecialchars(file.file_name)} (${formatBytes(file.file_size)})</li>`;
                        });
                    } else {
                        contentHtml += `<li>No recent public files.</li>`;
                    }
                    contentHtml += `</ul>
                        <h4>Recent Activities:</h4>
                        <ul>
                    `;
                    if (data.member.recent_activities.length > 0) {
                        data.member.recent_activities.forEach(activity => {
                            let icon = 'fas fa-info-circle';
                            switch (activity.activity_type) {
                                case 'upload_file': icon = 'fas fa-upload'; break;
                                case 'delete_file': icon = 'fas fa-trash'; break;
                                case 'delete_folder': icon = 'fas fa-trash'; break;
                                case 'rename_file': icon = 'fas fa-pen'; break;
                                case 'rename_folder': icon = 'fas fa-pen'; break;
                                case 'create_folder': icon = 'fas fa-folder-plus'; break;
                                case 'archive': icon = 'fas fa-archive'; break;
                                case 'download': icon = 'fas fa-download'; break;
                                case 'login': icon = 'fas fa-sign-in-alt'; break;
                                case 'share_link': icon = 'fas fa-share-alt'; break;
                            }
                            contentHtml += `<li><i class="${icon}"></i> ${htmlspecialchars(activity.description)} <span class="timestamp">${time_elapsed_string(activity.timestamp)} ago</span></li>`;
                        });
                    } else {
                        contentHtml += `<li>No recent activities.</li>`;
                    }
                    contentHtml += `</ul>`;
                    memberDetailContent.innerHTML = contentHtml;
                } else {
                    memberDetailName.textContent = 'Error';
                    memberDetailContent.innerHTML = `<p>${data.message}</p>`;
                }
            } catch (error) {
                console.error('Error fetching member details:', error);
                memberDetailName.textContent = 'Error';
                memberDetailContent.innerHTML = '<p>Failed to load member details.</p>';
            }
        }

        // Helper function for HTML escaping
        function htmlspecialchars(str) {
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return str.replace(/[&<>"']/g, function(m) { return map[m]; });
        }

        // Helper function for time elapsed string (replicate PHP's time_elapsed_string)
        function time_elapsed_string(datetime) {
            const now = new Date();
            const then = new Date(datetime.replace(/-/g, '/')); // Handle different date formats
            const seconds = Math.floor((now - then) / 1000);

            let interval = seconds / 31536000;
            if (interval > 1) return Math.floor(interval) + " years";
            interval = seconds / 2592000;
            if (interval > 1) return Math.floor(interval) + " months";
            interval = seconds / 86400;
            if (interval > 1) return Math.floor(interval) + " days";
            interval = seconds / 3600;
            if (interval > 1) return Math.floor(interval) + " hours";
            interval = seconds / 60;
            if (interval > 1) return Math.floor(interval) + " minutes";
            return Math.floor(seconds) + " seconds";
        }

        // Function to get file icon class based on extension (replicate PHP's getFileIconClassPhp)
        function getFileIconClass(fileName) {
            const ext = fileName.split('.').pop().toLowerCase();
            switch (ext) {
                case 'pdf': return 'fa-file-pdf';
                case 'doc': case 'docx': return 'fa-file-word';
                case 'xls': case 'xlsx': return 'fa-file-excel';
                case 'ppt': case 'pptx': return 'fa-file-powerpoint';
                case 'txt': case 'md': case 'log': case 'csv': case 'tex': return 'fa-file-alt';
                case 'jpg': case 'jpeg': case 'png': case 'gif': case 'bmp': case 'webp': case 'svg': case 'tiff': return 'fa-file-image';
                case 'zip': case 'rar': case '7z': case 'tar': case 'gz': case 'bz2': case 'xz': case 'iso': case 'dmg': case 'cab': case 'arj': return 'fa-file-archive';
                case 'mp3': case 'wav': case 'ogg': case 'flac': case 'aac': case 'm4a': case 'alac': case 'wma': case 'opus': case 'amr': case 'mid': return 'fa-file-audio';
                case 'mp4': case 'avi': case 'mov': case 'wmv': case 'flv': case 'mkv': case 'webm': case '3gp': case 'm4v': case 'mpg': case 'mpeg': case 'ts': case 'ogv': return 'fa-file-video';
                case 'html': case 'htm': case 'css': case 'js': case 'php': case 'py': case 'java': case 'c': case 'cpp': case 'h': case 'json': case 'xml': case 'sql': case 'sh': case 'ts': case 'tsx': case 'jsx': case 'vue': case 'cs': case 'rb': case 'go': case 'swift': case 'bat': case 'ini': case 'yml': case 'yaml': case 'pl': case 'r': return 'fa-file-code';
                case 'exe': case 'msi': case 'apk': case 'ipa': case 'jar': case 'appimage': case 'bin': return 'fa-box';
                case 'torrent': case 'nzb': case 'ed2k': case 'part': case '!ut': return 'fa-magnet';
                default: return 'fa-file';
            }
        }

        // Helper function for formatBytes (replicate PHP's formatBytes)
        function formatBytes(bytes, precision = 2) {
            const units = ['B', 'KB', 'MB', 'GB', 'TB'];
            bytes = Math.max(bytes, 0);
            const pow = Math.floor((bytes ? Math.log(bytes) : 0) / Math.log(1024));
            const unitIndex = Math.min(pow, units.length - 1);
            bytes /= (1 << (10 * unitIndex));
            return bytes.toFixed(precision) + ' ' + units[unitIndex];
        }


        // --- Chart.js Initialization ---
        document.addEventListener('DOMContentLoaded', function() {
            // Activity Distribution Pie Chart
            const activityCtx = document.getElementById('activityDistributionChart').getContext('2d');
            const activityData = <?php echo json_encode(array_values($activityDistribution)); ?>;
            const activityLabels = <?php echo json_encode(array_keys($activityDistribution)); ?>;
            const activityColors = [
                '#0078D7', // blue
                '#4CAF50', // green
                '#FF8C00', // orange
                '#E81123', // red
                '#8E24AA', // purple
                '#00B294', // teal
                '#FFB900', // gold
                '#505050'  // dark gray
            ];

            new Chart(activityCtx, {
                type: 'pie',
                data: {
                    labels: activityLabels,
                    datasets: [{
                        data: activityData,
                        backgroundColor: activityColors,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: 'var(--metro-text-color)',
                                font: {
                                    family: 'Segoe UI'
                                }
                            }
                        },
                        title: {
                            display: false,
                            text: 'Activity Distribution'
                        }
                    }
                }
            });

            // Top Members by Public Files Bar Chart
            const membersCtx = document.getElementById('topMembersPublicFilesChart').getContext('2d');
            const membersLabels = <?php echo json_encode(array_column($topMembersPublicFiles, 'username')); ?>;
            const membersData = <?php echo json_encode(array_column($topMembersPublicFiles, 'public_files_count')); ?>;

            new Chart(membersCtx, {
                type: 'bar',
                data: {
                    labels: membersLabels,
                    datasets: [{
                        label: 'Public Files',
                        data: membersData,
                        backgroundColor: 'var(--metro-blue)',
                        borderColor: 'var(--metro-dark-blue)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        title: {
                            display: false,
                            text: 'Top Members by Public Files'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: 'var(--metro-text-color)',
                                font: {
                                    family: 'Segoe UI'
                                }
                            },
                            grid: {
                                color: 'var(--metro-light-gray)'
                            }
                        },
                        x: {
                            ticks: {
                                color: 'var(--metro-text-color)',
                                font: {
                                    family: 'Segoe UI'
                                }
                            },
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // Daily Activity Line Chart
            const dailyCtx = document.getElementById('dailyActivityChart').getContext('2d');
            const dailyLabels = <?php echo json_encode(array_keys($dailyActivities)); ?>;
            const dailyData = <?php echo json_encode(array_values($dailyActivities)); ?>;

            new Chart(dailyCtx, {
                type: 'line',
                data: {
                    labels: dailyLabels,
                    datasets: [{
                        label: 'Activities',
                        data: dailyData,
                        borderColor: 'var(--metro-success)',
                        backgroundColor: 'rgba(76, 175, 80, 0.2)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        title: {
                            display: false,
                            text: 'Daily Activity Trend'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                color: 'var(--metro-text-color)',
                                font: {
                                    family: 'Segoe UI'
                                }
                            },
                            grid: {
                                color: 'var(--metro-light-gray)'
                            }
                        },
                        x: {
                            ticks: {
                                color: 'var(--metro-text-color)',
                                font: {
                                    family: 'Segoe UI'
                                }
                            },
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
