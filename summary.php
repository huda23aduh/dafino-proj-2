<?php
include 'config.php';
include 'functions.php';

// Data simulasi untuk dashboard
// Anda perlu mengganti ini dengan query database aktual Anda
// untuk mendapatkan data real-time

// 1. Total Files Uploaded
$totalFiles = 0;
$stmt = $conn->prepare("SELECT COUNT(id) AS total_files FROM files");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
if ($row['total_files']) {
    $totalFiles = $row['total_files'];
}
$stmt->close();

// 2. Total Folders
$totalFolders = 0;
$stmt = $conn->prepare("SELECT COUNT(id) AS total_folders FROM folders");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
if ($row['total_folders']) {
    $totalFolders = $row['total_folders'];
}
$stmt->close();

// 3. Total Storage Usage (from index.php)
$totalStorageGB = 500; // Misalnya, total kapasitas penyimpanan 500 GB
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
$freeStorageGB = $totalStorageGB - $usedStorageGB;

// 4. Last Uploaded Files (e.g., last 5 files)
$lastUploadedFiles = [];
$stmt = $conn->prepare("SELECT file_name, file_size, uploaded_at FROM files ORDER BY uploaded_at DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $lastUploadedFiles[] = $row;
}
$stmt->close();

// 5. File Type Distribution
$fileTypeDistribution = [];
$stmt = $conn->prepare("SELECT file_type, COUNT(id) as count FROM files GROUP BY file_type");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $fileTypeDistribution[$row['file_type']] = $row['count'];
}
$stmt->close();

// Prepare data for Chart.js (File Type Distribution)
$fileTypeLabels = json_encode(array_map('strtoupper', array_keys($fileTypeDistribution)));
$fileTypeData = json_encode(array_values($fileTypeDistribution));

// 6. Uploads per Month (last 12 months)
$uploadsPerMonth = [];
// Initialize all 12 months with 0
for ($i = 0; $i < 12; $i++) {
    $month = date('Y-m', strtotime("-$i months"));
    $uploadsPerMonth[$month] = 0;
}

$stmt = $conn->prepare("SELECT DATE_FORMAT(uploaded_at, '%Y-%m') as month, COUNT(id) as count FROM files GROUP BY month ORDER BY month DESC LIMIT 12");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $uploadsPerMonth[$row['month']] = $row['count'];
}
$stmt->close();

// Ensure data is ordered correctly for the chart (oldest to newest)
ksort($uploadsPerMonth);
$monthLabels = json_encode(array_map(function($date) {
    return date('M Y', strtotime($date . '-01')); // Format to "Jan 2023"
}, array_keys($uploadsPerMonth)));
$monthData = json_encode(array_values($uploadsPerMonth));

// 7. Storage Usage Per Month (previously Per User)
$storageUsagePerMonth = [];
// Initialize all 12 months with 0 bytes
for ($i = 0; $i < 12; $i++) {
    $month = date('Y-m', strtotime("-$i months"));
    $storageUsagePerMonth[$month] = 0;
}

// Query to get total file size uploaded per month
$stmt = $conn->prepare("SELECT DATE_FORMAT(uploaded_at, '%Y-%m') as month, SUM(file_size) as total_size FROM files GROUP BY month ORDER BY month DESC LIMIT 12");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $storageUsagePerMonth[$row['month']] = $row['total_size'];
}
$stmt->close();

// Ensure data is ordered correctly for the chart (oldest to newest)
ksort($storageUsagePerMonth);
$storageMonthLabels = json_encode(array_map(function($date) {
    return date('M Y', strtotime($date . '-01')); // Format to "Jan 2023"
}, array_keys($storageUsagePerMonth)));
$storageMonthData = json_encode(array_values($storageUsagePerMonth));

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Dafino Cloud Storage</title>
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
            width: 190px; /* Wider sidebar for Metro feel */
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
            /* Sticky header styles */
            position: sticky;
            top: -30px; /* Adjust based on padding-top of main-content */
            background-color: #FFFFFF; /* White background to cover content below */
            z-index: 100; /* Ensure it stays on top */
            padding-top: 30px; /* Add padding to compensate for sticky top */
            margin-top: -30px; /* Negative margin to pull it up */
        }

        .header-main h1 {
            margin: 0;
            color: var(--metro-text-color);
            font-size: 2.5em;
            font-weight: 300;
        }

        /* Dashboard Specific Styles */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* Adjusted minmax for better fit */
            gap: 20px;
            margin-bottom: 30px;
        }

        .dashboard-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out;
        }
        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }

        .dashboard-card.small {
            flex-direction: row;
            justify-content: flex-start;
            text-align: left;
            padding: 15px 20px;
        }

        .dashboard-card.small .icon-wrapper {
            font-size: 2.5em;
            margin-right: 15px;
            color: var(--metro-blue); /* Metro blue for icons */
        }

        .dashboard-card h3 {
            margin-top: 0;
            color: var(--metro-text-color);
            font-size: 1.5em;
            margin-bottom: 10px;
            font-weight: 400;
        }

        .dashboard-card p {
            margin: 0;
            color: var(--metro-dark-gray);
            font-size: 1.1em;
        }

        .dashboard-card .count {
            font-size: 1.8em; /* Larger count */
            font-weight: 600;
            color: var(--metro-blue); /* Metro blue for counts */
            margin-top: 5px;
        }

        .chart-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 20px;
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out;
        }
        .chart-container:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }
        .chart-container h3 {
            color: var(--metro-text-color);
            font-weight: 300;
            font-size: 1.8em;
            margin-top: 0;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--metro-light-gray);
            padding-bottom: 10px;
        }

        .last-uploaded-files {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 20px;
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out;
        }
        .last-uploaded-files:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
        }

        .last-uploaded-files h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: var(--metro-text-color);
            font-weight: 300;
            font-size: 1.8em;
            border-bottom: 1px solid var(--metro-light-gray);
            padding-bottom: 10px;
        }

        .last-uploaded-files ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .last-uploaded-files li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--metro-light-gray);
            font-size: 0.95em;
        }

        .last-uploaded-files li:last-child {
            border-bottom: none;
        }

        .last-uploaded-files .file-info {
            display: flex;
            align-items: center;
            flex-grow: 1;
            min-width: 0; /* Allow content to shrink */
        }

        .last-uploaded-files .file-icon {
            margin-right: 12px;
            font-size: 1.3em;
            width: 28px;
            text-align: center;
            flex-shrink: 0;
        }
        .last-uploaded-files .file-name {
            font-weight: 400;
            color: var(--metro-text-color);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%; /* Ensure it respects parent width */
            display: block;
        }
        .last-uploaded-files .file-meta {
            font-size: 0.85em;
            color: var(--metro-dark-gray);
            flex-shrink: 0; /* Prevent meta from shrinking */
            margin-left: 10px;
        }
        /* Icon colors from index.php for consistency */
        .file-icon.pdf { color: #E81123; } /* Red */
        .file-icon.doc { color: #2B579A; } /* Dark Blue */
        .file-icon.xls { color: #107C10; } /* Dark Green */
        .file-icon.ppt { color: #D24726; } /* Orange-Red */
        .file-icon.jpg, .file-icon.png, .file-icon.gif { color: #8E24AA; } /* Purple */
        .file-icon.zip { color: #F7B500; } /* Amber */
        .file-icon.txt { color: #666666; } /* Dark Gray */
        .file-icon.exe, .file-icon.apk { color: #0078D7; } /* Metro Blue */
        .file-icon.mp3, .file-icon.wav { color: #00B294; } /* Teal */
        .file-icon.mp4, .file-icon.avi { color: #FFB900; } /* Gold */
        .file-icon.html, .file-icon.css, .file-icon.js, .file-icon.php, .file-icon.py, .file-icon.json, .file-icon.sql, .file-icon.java, .file-icon.c { color: #505050; } /* Code files: dark gray */
        .file-icon.folder { color: #FFD700; } /* Gold for folders */
        .file-icon.default { color: #999999; } /* Light Gray */

        /* Windows 7-like Animations */
        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.95);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes slideInFromTop {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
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
            <li><a href="summary.php" class="active"><i class="fas fa-chart-line"></i> Summary</a></li>
            <li><a href="members.php"><i class="fas fa-users"></i> Members</a></li> <!-- NEW: Members Link -->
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
            <h1>Activity Log</h1>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card small">
                <div class="icon-wrapper"><i class="fas fa-file-upload"></i></div>
                <div>
                    <h4>Total Files Uploaded</h4>
                    <p class="count"><?php echo $totalFiles; ?></p>
                </div>
            </div>

            <div class="dashboard-card small">
                <div class="icon-wrapper"><i class="fas fa-folder"></i></div>
                <div>
                    <h4>Total Folders</h4>
                    <p class="count"><?php echo $totalFolders; ?></p>
                </div>
            </div>

            <div class="dashboard-card small">
                <div class="icon-wrapper"><i class="fas fa-database"></i></div>
                <div>
                    <h4>Total Storage Used</h4>
                    <p class="count"><?php echo formatBytes($usedStorageBytes); ?></p>
                    <p class="storage-text">of <?php echo formatBytes($totalStorageGB * 1024 * 1024 * 1024); ?></p>
                </div>
            </div>

             <div class="dashboard-card small">
                <div class="icon-wrapper"><i class="fas fa-percentage"></i></div>
                <div>
                    <h4>Storage Used (%)</h4>
                    <p class="count"><?php echo round($usedPercentage, 2); ?>%</p>
                </div>
            </div>
        </div>

        <div class="dashboard-grid" style="grid-template-columns: 2fr 1fr;">
            <div class="chart-container">
                <h3>Uploads Per Month</h3>
                <canvas id="uploadsPerMonthChart"></canvas>
            </div>

            <div class="chart-container">
                <h3>File Type Distribution</h3>
                <canvas id="fileTypeChart"></canvas>
            </div>
        </div>

        <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr;">
            <div class="last-uploaded-files">
                <h3>Last Uploaded Files</h3>
                <ul>
                    <?php if (empty($lastUploadedFiles)): ?>
                        <li>No recent uploads.</li>
                    <?php else: ?>
                        <?php foreach ($lastUploadedFiles as $file): ?>
                            <li>
                                <div class="file-info">
                                    <i class="fas <?php echo getFileIconClassPhp($file['file_name']); ?> file-icon"></i>
                                    <span class="file-name"><?php echo htmlspecialchars($file['file_name']); ?></span>
                                </div>
                                <span class="file-meta"><?php echo formatBytes($file['file_size']); ?> - <?php echo date('Y-m-d H:i', strtotime($file['uploaded_at'])); ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="chart-container">
                <h3>Storage Usage</h3> <!-- Changed title here -->
                <canvas id="storageUsageChart"></canvas> <!-- Changed ID here -->
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Uploads Per Month Chart
            const uploadsPerMonthCtx = document.getElementById('uploadsPerMonthChart').getContext('2d');
            new Chart(uploadsPerMonthCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo $monthLabels; ?>,
                    datasets: [{
                        label: 'Files Uploaded',
                        data: <?php echo $monthData; ?>,
                        backgroundColor: 'var(--metro-blue)', // Use Metro blue
                        borderColor: 'var(--metro-blue)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Files',
                                color: 'var(--metro-text-color)'
                            },
                            ticks: {
                                color: 'var(--metro-dark-gray)'
                            },
                            grid: {
                                color: 'var(--metro-light-gray)'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Month',
                                color: 'var(--metro-text-color)'
                            },
                            ticks: {
                                color: 'var(--metro-dark-gray)'
                            },
                            grid: {
                                color: 'var(--metro-light-gray)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: 'var(--metro-text-color)'
                            }
                        }
                    }
                }
            });

            // File Type Distribution Chart
            const fileTypeCtx = document.getElementById('fileTypeChart').getContext('2d');
            const fileTypeColors = [
                '#E81123', '#0078D7', '#4CAF50', '#FF8C00', '#8E24AA', /* Metro-inspired colors */
                '#F7B500', '#666666', '#00B294', '#D24726', '#2B579A',
                '#107C10', '#FFB900', '#505050', '#999999', '#0056b3',
                '#C8C8C8', '#E1E1E1', '#2D2D30', '#333333', '#F0F0F0'
            ];
            new Chart(fileTypeCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo $fileTypeLabels; ?>,
                    datasets: [{
                        data: <?php echo $fileTypeData; ?>,
                        backgroundColor: fileTypeColors,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                color: 'var(--metro-text-color)'
                            }
                        },
                        title: {
                            display: false,
                            text: 'File Type Distribution'
                        }
                    }
                }
            });

            // Storage Usage Per Month Chart (previously Per User)
            const storageUsageCtx = document.getElementById('storageUsageChart').getContext('2d'); // Changed ID here
            new Chart(storageUsageCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo $storageMonthLabels; ?>, // Using new labels
                    datasets: [{
                        label: 'Storage Used',
                        data: <?php echo $storageMonthData; ?>, // Using new data
                        backgroundColor: 'var(--metro-success)', // Use Metro success color
                        borderColor: 'var(--metro-success)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true, // Changed from indexAxis: 'y' to standard bar chart
                    scales: {
                        x: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Month',
                                color: 'var(--metro-text-color)'
                            },
                            ticks: {
                                color: 'var(--metro-dark-gray)'
                            },
                            grid: {
                                color: 'var(--metro-light-gray)'
                            }
                        },
                        y: {
                            title: {
                                display: true,
                                text: 'Storage Used',
                                color: 'var(--metro-text-color)'
                            },
                            ticks: {
                                color: 'var(--metro-dark-gray)',
                                callback: function(value, index, values) {
                                    return formatBytes(value); // Custom formatting function
                                }
                            },
                            grid: {
                                color: 'var(--metro-light-gray)'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: 'var(--metro-text-color)'
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) { // Changed from x to y for vertical bar chart
                                        label += formatBytes(context.parsed.y);
                                    }
                                    return label;
                                }
                            }
                        }
                    }
                }
            });

            // Helper function to format bytes (replicate from PHP's formatBytes)
            function formatBytes(bytes, precision = 2) {
                const units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
                bytes = Math.max(bytes, 0);
                const pow = Math.floor((bytes ? Math.log(bytes) : 0) / Math.log(1024));
                const p = Math.min(pow, units.length - 1);
                bytes /= (1 << (10 * p));
                return bytes.toFixed(precision) + ' ' + units[p];
            }
        });
    </script>
</body>
</html>
