<?php
include 'config.php';
include 'functions.php'; // Include functions.php file

session_start();
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user information
$stmt = $conn->prepare("SELECT username, email, full_name, created_at, profile_picture, phone_number, date_of_birth, account_status FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    // User not found, redirect to login
    header("Location: login.php");
    exit();
}

// Simulate account status if not present in DB
if (!isset($user['account_status']) || empty($user['account_status'])) {
    $user['account_status'] = 'Active'; // Default status
}

// Data simulasi untuk penyimpanan (Ganti dengan data aktual dari database/sistem Anda)
$totalStorageGB = 500; // e.g., total storage capacity 500 GB
$usedStorageBytes = 0;
// Calculate used storage from files table (sum of file_size)
$stmt = $conn->prepare("SELECT SUM(file_size) as total_size FROM files WHERE user_id = ?"); // Assuming files are linked to users
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
if ($row['total_size']) {
    $usedStorageBytes = $row['total_size'];
}
$stmt->close();
$usedStorageGB = $usedStorageBytes / (1024 * 1024 * 1024); // Convert bytes to GB

$usedPercentage = ($totalStorageGB > 0) ? ($usedStorageGB / $totalStorageGB) * 100 : 0;
if ($usedPercentage > 100) $usedPercentage = 100; // Cap at 100%
$freeStorageGB = $totalStorageGB - $usedStorageGB;

// Handle form submissions (Password Change, Profile Edit, Delete Account)
$notification_message = '';
$notification_type = '';

// Handle Password Change (This part will now be handled by AJAX from the modal)
// We keep the PHP logic here to process the AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password_ajax'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // Verify old password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $db_password = $result->fetch_assoc()['password'];
    $stmt->close();

    if (!password_verify($old_password, $db_password)) {
        echo json_encode(['success' => false, 'message' => 'Old password is incorrect.']);
    } elseif ($new_password !== $confirm_new_password) {
        echo json_encode(['success' => false, 'message' => 'New password confirmation does not match.']);
    } elseif (strlen($new_password) < 6) { // Example: minimum password length
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long.']);
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $user_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Password changed successfully.']);
            logActivity($conn, $user_id, 'change_password', 'Changed account password.');
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to change password.']);
        }
        $stmt->close();
    }
    exit(); // Important: exit after AJAX response
}


// Handle Profile Edit (for full_name, phone_number, date_of_birth, profile_picture)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_profile_submit'])) {
    $full_name = $_POST['full_name'];
    $phone_number = $_POST['phone_number'];
    $date_of_birth = $_POST['date_of_birth'];
    $profile_picture = $user['profile_picture']; // Keep existing if not updated

    // Handle profile picture upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/profile_pictures/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_extension = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        $max_file_size = 2 * 1024 * 1024; // 2 MB

        if (!in_array($file_extension, $allowed_extensions)) {
            $notification_message = 'Only JPG, JPEG, PNG, and GIF files are allowed.';
            $notification_type = 'error';
        } elseif ($_FILES['profile_picture']['size'] > $max_file_size) {
            $notification_message = 'File size is too large. Maximum 2MB.';
            $notification_type = 'error';
        } else {
            $new_file_name = uniqid('profile_') . '.' . $file_extension;
            $target_file = $target_dir . $new_file_name;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
                // Delete old profile picture if it's not the default one
                if ($profile_picture && $profile_picture !== 'img/default_avatar.png' && file_exists($profile_picture)) {
                    unlink($profile_picture);
                }
                $profile_picture = $target_file;
            } else {
                $notification_message = 'Failed to upload profile picture.';
                $notification_type = 'error';
            }
        }
    }

    if (empty($notification_message)) { // Only update if no file upload error
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, profile_picture = ?, phone_number = ?, date_of_birth = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $full_name, $profile_picture, $phone_number, $date_of_birth, $user_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully.']);
            logActivity($conn, $user_id, 'update_profile', 'Updated profile information.');
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update profile.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => $notification_message]);
    }
    exit(); // Important: exit after AJAX response
}


// Handle Delete Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    // Start a transaction for atomic deletion
    $conn->begin_transaction();
    try {
        // 1. Delete user's files from storage and database
        $stmt_files = $conn->prepare("SELECT file_path FROM files WHERE user_id = ?");
        $stmt_files->bind_param("i", $user_id);
        $stmt_files->execute();
        $result_files = $stmt_files->get_result();
        while ($file_row = $result_files->fetch_assoc()) {
            if (file_exists($file_row['file_path'])) {
                unlink($file_row['file_path']);
            }
        }
        $stmt_files->close();

        $stmt_delete_files = $conn->prepare("DELETE FROM files WHERE user_id = ?");
        $stmt_delete_files->bind_param("i", $user_id);
        $stmt_delete_files->execute();
        $stmt_delete_files->close();

        // 2. Delete user's folders from database (assuming cascade delete or handle recursively)
        // For simplicity, assuming folders are also linked to user_id and can be deleted directly
        // A more robust solution would involve a recursive function to delete subfolders and their files first
        $stmt_delete_folders = $conn->prepare("DELETE FROM folders WHERE user_id = ?");
        $stmt_delete_folders->bind_param("i", $user_id);
        $stmt_delete_folders->execute();
        $stmt_delete_folders->close();

        // 3. Delete profile picture if not default
        if ($user['profile_picture'] && $user['profile_picture'] !== 'img/default_avatar.png' && file_exists($user['profile_picture'])) {
            unlink($user['profile_picture']);
        }

        // 4. Delete user record
        $stmt_delete_user = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt_delete_user->bind_param("i", $user_id);
        $stmt_delete_user->execute();
        $stmt_delete_user->close();

        $conn->commit();
        logActivity($conn, $user_id, 'delete_account', 'Permanently deleted account.');
        session_destroy();
        header("Location: login.php?message=Account deleted successfully.");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $notification_message = 'Failed to delete account: ' . $e->getMessage();
        $notification_type = 'error';
    }
}

// --- LOGIC TO RETRIEVE ACTIVITY DATA FROM 'activities' TABLE ---
$activity_logs = [];
$stmt_activities = $conn->prepare("SELECT activity_type, description, timestamp FROM activities WHERE user_id = ? ORDER BY timestamp ASC");
$stmt_activities->bind_param("i", $user_id);
$stmt_activities->execute();
$result_activities = $stmt_activities->get_result();
while ($row = $result_activities->fetch_assoc()) {
    $activity_logs[] = $row;
}
$stmt_activities->close();

$daily_activities_count = [];
foreach ($activity_logs as $log) {
    $date = date('Y-m-d', strtotime($log['timestamp']));
    if (!isset($daily_activities_count[$date])) {
        $daily_activities_count[$date] = 0;
    }
    $daily_activities_count[$date]++;
}
ksort($daily_activities_count);

$chart_labels = array_keys($daily_activities_count);
$chart_data = array_values($daily_activities_count);

if (empty($chart_labels)) {
    $chart_labels = [];
    $chart_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $chart_labels[] = date('Y-m-d', strtotime("-$i days"));
        $chart_data[] = 0;
    }
}

// --- NEW LOGIC FOR MANAGING ADDITIONAL EMAILS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_email'])) {
    $new_email = trim($_POST['new_email']);

    if (empty($new_email)) {
        $notification_message = 'Email cannot be empty.';
        $notification_type = 'error';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $notification_message = 'Invalid email format.';
        $notification_type = 'error';
    } else {
        // Check if email is already the primary email for this user
        if ($new_email === $user['email']) {
            $notification_message = 'This email is already your primary email.';
            $notification_type = 'error';
        } else {
            // Check if email already exists in user_emails table for this user
            $stmt_check = $conn->prepare("SELECT id FROM user_emails WHERE user_id = ? AND email = ?");
            $stmt_check->bind_param("is", $user_id, $new_email);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            if ($result_check->num_rows > 0) {
                $notification_message = 'This email is already registered as your additional email.';
                $notification_type = 'error';
            } else {
                // Check if email is already registered as primary email for another user
                $stmt_check_main = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt_check_main->bind_param("si", $new_email, $user_id);
                $stmt_check_main->execute();
                $result_check_main = $stmt_check_main->get_result();
                if ($result_check_main->num_rows > 0) {
                    $notification_message = 'This email is already used by another account.';
                    $notification_type = 'error';
                } else {
                    // Insert new email into database
                    $stmt_insert = $conn->prepare("INSERT INTO user_emails (user_id, email) VALUES (?, ?)");
                    $stmt_insert->bind_param("is", $user_id, $new_email);
                    if ($stmt_insert->execute()) {
                        $notification_message = 'Email "' . htmlspecialchars($new_email) . '" added successfully!';
                        $notification_type = 'success';
                        logActivity($conn, $user_id, 'add_email', 'Added additional email: ' . htmlspecialchars($new_email));
                    } else {
                        $notification_message = 'Failed to add email: ' . $conn->error;
                        $notification_type = 'error';
                    }
                    $stmt_insert->close();
                }
                $stmt_check_main->close();
            }
            $stmt_check->close();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_additional_email'])) {
    $email_id_to_delete = (int)$_POST['email_id_to_delete'];

    $stmt_delete = $conn->prepare("DELETE FROM user_emails WHERE id = ? AND user_id = ?");
    $stmt_delete->bind_param("ii", $email_id_to_delete, $user_id);
    if ($stmt_delete->execute()) {
        if ($stmt_delete->affected_rows > 0) {
            $notification_message = 'Additional email deleted successfully.';
            $notification_type = 'success';
            logActivity($conn, $user_id, 'delete_email', 'Deleted additional email with ID: ' . $email_id_to_delete);
        } else {
            $notification_message = 'Email not found or not authorized to delete.';
            $notification_type = 'error';
        }
    } else {
        $notification_message = 'Failed to delete email: ' . $conn->error;
        $notification_type = 'error';
    }
    $stmt_delete->close();
}

// Get list of additional emails for the user
$additional_emails = [];
$stmt_emails = $conn->prepare("SELECT id, email, is_verified FROM user_emails WHERE user_id = ? ORDER BY created_at ASC");
$stmt_emails->bind_param("i", $user_id);
$stmt_emails->execute();
$result_emails = $stmt_emails->get_result();
while ($row = $result_emails->fetch_assoc()) {
    $additional_emails[] = $row;
}
$stmt_emails->close();

// Fetch total files for the user
$total_files = 0;
$stmt_total_files = $conn->prepare("SELECT COUNT(id) AS total_files FROM files WHERE user_id = ?");
$stmt_total_files->bind_param("i", $user_id);
$stmt_total_files->execute();
$result_total_files = $stmt_total_files->get_result();
$row_total_files = $result_total_files->fetch_assoc();
if ($row_total_files) {
    $total_files = $row_total_files['total_files'];
}
$stmt_total_files->close();


// Simulate user role (You can fetch this from the database if available)
$user_role = "Free User"; // Example

// Map account status from DB to display text
$account_status_display = [
    'Active' => 'Active',
    'Inactive' => 'Inactive',
    'None' => 'None',
    'Lost' => 'Lost'
];
$current_account_status = $account_status_display[$user['account_status']] ?? 'Unknown';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profile - Dafino Cloud Storage</title>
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
            width: 250px; /* Fixed width for consistent sidebar size */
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

        /* Main Content Area */
        .main-content {
            flex-grow: 1;
            padding: 30px;
            display: flex;
            flex-direction: column;
            overflow-y: auto; /* Enable scrolling for content */
            background-color:rgb(255, 255, 255); /* White background for content area */
            border-radius: 8px;
            margin: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* Dashboard Header */
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px; /* Adjusted margin-bottom */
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

        .dashboard-header h1 {
            margin: 0;
            color: var(--metro-text-color);
            font-size: 2.5em;
            font-weight: 300;
        }

        .dashboard-header .user-info {
            display: flex;
            align-items: center;
        }

        .dashboard-header .user-info span {
            margin-right: 15px;
            font-size: 1.1em;
            color: var(--metro-text-color); /* Changed to metro-text-color */
        }

        .dashboard-header .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--metro-light-gray); /* Changed to metro-light-gray */
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }

        /* Dashboard Grid Layout */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr; /* Adjust as needed for responsiveness */
            gap: 25px;
        }

        .card {
            background-color: white;
            border-radius: 8px; /* Softer rounded corners, consistent with index.php */
            box-shadow: 0 5px 15px rgba(0,0,0,0.1); /* More pronounced shadow, consistent with index.php */
            padding: 30px;
            overflow: hidden; /* For image in profile card */
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out; /* Added transition */
        }
        .card:hover { /* Added hover effect */
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        /* My Profile Card */
        .profile-card {
            display: flex;
            flex-direction: column;
            align-items: center; /* Center content horizontally */
            text-align: center;
            position: relative; /* For the background image */
            padding-top: 0; /* Remove initial padding to allow bg to go to top */
        }

        .profile-header-bg {
            width: 100%;
            height: 150px; /* Height for the background image */
            background: linear-gradient(to right, #0078D7, #4CAF50); /* Metro-inspired gradient */
            position: absolute;
            top: 0;
            left: 0;
            border-top-left-radius: 8px; /* Consistent with card border-radius */
            border-top-right-radius: 8px; /* Consistent with card border-radius */
        }

        .profile-card .profile-picture-container {
            position: relative;
            margin-top: 50px; /* Push image down to show background */
            z-index: 1; /* Ensure image is above background */
            cursor: pointer; /* Indicate it's clickable */
        }

        .profile-card img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #fff; /* White border around profile picture */
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .profile-card .edit-profile-picture-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .profile-card .profile-picture-container:hover .edit-profile-picture-overlay {
            opacity: 1;
        }

        .profile-card .edit-profile-picture-overlay i {
            color: white;
            font-size: 2em;
        }

        .profile-card h3 {
            margin-top: 20px;
            margin-bottom: 5px;
            font-size: 1.8em;
            color: var(--metro-text-color); /* Consistent color */
        }

        .profile-card p {
            font-size: 1em;
            color: var(--metro-dark-gray); /* Consistent color */
            margin-bottom: 20px;
        }

        .profile-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr; /* Two columns for info */
            gap: 10px 20px; /* Row and column gap */
            width: 100%;
            padding: 20px;
            box-sizing: border-box;
            text-align: left; /* Align text within grid items */
        }

        .profile-info-item strong {
            display: block;
            font-size: 0.9em;
            color: var(--metro-dark-gray); /* Consistent color */
            margin-bottom: 3px;
        }

        .profile-info-item span {
            font-size: 1.1em;
            color: var(--metro-text-color); /* Consistent color */
        }

        .profile-info-item.full-width {
            grid-column: span 2; /* Make this item span both columns */
        }

        .profile-stats {
            display: flex;
            justify-content: space-around;
            width: 100%;
            padding: 20px;
            border-top: 1px solid var(--metro-light-gray); /* Consistent border */
            margin-top: 20px;
            box-sizing: border-box;
        }

        .profile-stats-item {
            text-align: center;
        }

        .profile-stats-item strong {
            display: block;
            font-size: 1.5em;
            color: var(--metro-text-color); /* Consistent color */
            margin-bottom: 5px;
        }

        .profile-stats-item span {
            font-size: 0.9em;
            color: var(--metro-dark-gray); /* Consistent color */
        }

        .profile-actions-buttons {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            padding: 20px;
            border-top: 1px solid var(--metro-light-gray); /* Consistent border */
            margin-top: 20px;
        }

        .profile-actions-buttons .profile-button {
            background-color: var(--metro-blue); /* Consistent button style */
            color: white;
            border: none;
            padding: 10px 20px; /* Consistent padding */
            border-radius: 3px; /* Consistent border-radius */
            cursor: pointer;
            font-size: 1em; /* Consistent font-size */
            transition: background-color 0.2s ease-out, transform 0.1s ease-out; /* Consistent transition */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* Consistent shadow */
            margin-top: 0; /* Override default button margin */
        }

        .profile-actions-buttons .profile-button:hover {
            background-color: var(--metro-dark-blue); /* Consistent hover */
            transform: translateY(-1px);
        }
        .profile-actions-buttons .profile-button:active {
            transform: translateY(0); /* Consistent active */
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        /* Activity History Card */
        .activity-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--metro-light-gray); /* Consistent border */
            padding-bottom: 10px; /* Consistent padding */
        }

        .activity-card .card-header h2 {
            font-size: 1.8em; /* Consistent font-size */
            margin: 0;
            color: var(--metro-text-color); /* Consistent color */
            font-weight: 300; /* Consistent font-weight */
        }

        .activity-card .chart-container {
            position: relative;
            height: 250px; /* Set a fixed height for the chart */
            width: 100%;
            margin-bottom: 20px;
        }

        /* Calendar Filter */
        .calendar-filter {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
            align-items: flex-end;
        }

        .calendar-filter .form-group {
            margin-bottom: 0; /* Remove default form-group margin */
            flex: 1; /* Allow items to grow */
            min-width: 150px; /* Minimum width for date inputs */
        }

        .calendar-filter label {
            font-weight: 600; /* Consistent font-weight */
            color: var(--metro-text-color); /* Consistent color */
            margin-bottom: 8px; /* Consistent margin */
            display: block;
        }

        .calendar-filter input[type="date"] {
            width: calc(100% - 20px); /* Consistent width */
            padding: 12px; /* Consistent padding */
            border: 1px solid var(--metro-medium-gray); /* Consistent border */
            border-radius: 3px; /* Consistent border-radius */
            font-size: 1em; /* Consistent font-size */
            box-sizing: border-box; /* Include padding in width */
            background-color: #F9F9F9; /* Consistent background */
            transition: border-color 0.2s ease-out, box-shadow 0.2s ease-out; /* Consistent transition */
        }
        .calendar-filter input[type="date"]:focus { /* Consistent focus */
            border-color: var(--metro-blue);
            box-shadow: 0 0 0 2px rgba(0,120,215,0.3);
            outline: none;
            background-color: #FFFFFF;
        }

        .calendar-filter button {
            background-color: var(--metro-blue); /* Consistent button style */
            color: white;
            border: none;
            padding: 12px 25px; /* Consistent padding */
            border-radius: 3px; /* Consistent border-radius */
            cursor: pointer;
            font-size: 1.1em; /* Consistent font-size */
            transition: background-color 0.2s ease-out, transform 0.1s ease-out; /* Consistent transition */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* Consistent shadow */
        }

        .calendar-filter button:hover {
            background-color: var(--metro-dark-blue); /* Consistent hover */
            transform: translateY(-1px);
        }
        .calendar-filter button:active {
            transform: translateY(0); /* Consistent active */
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        #filterResult {
            margin-top: 10px;
            font-weight: 600; /* Consistent font-weight */
            color: var(--metro-text-color); /* Consistent color */
        }

        /* Add Email Card */
        .add-email-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--metro-light-gray); /* Consistent border */
            padding-bottom: 10px; /* Consistent padding */
        }

        .add-email-card .card-header h2 {
            font-size: 1.8em; /* Consistent font-size */
            margin: 0;
            color: var(--metro-text-color); /* Consistent color */
            font-weight: 300; /* Consistent font-weight */
        }

        .add-email-card .email-input-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .add-email-card .email-input-group input[type="email"] {
            flex-grow: 1;
            width: calc(100% - 20px); /* Consistent width */
            padding: 12px; /* Consistent padding */
            border: 1px solid var(--metro-medium-gray); /* Consistent border */
            border-radius: 3px; /* Consistent border-radius */
            font-size: 1em; /* Consistent font-size */
            background-color: #F9F9F9; /* Consistent background */
            transition: border-color 0.2s ease-out, box-shadow 0.2s ease-out; /* Consistent transition */
        }
        .add-email-card .email-input-group input[type="email"]:focus { /* Consistent focus */
            border-color: var(--metro-blue);
            box-shadow: 0 0 0 2px rgba(0,120,215,0.3);
            outline: none;
            background-color: #FFFFFF;
        }

        .add-email-card .email-input-group button {
            background-color: var(--metro-blue); /* Consistent button style */
            color: white;
            border: none;
            padding: 12px 25px; /* Consistent padding */
            border-radius: 3px; /* Consistent border-radius */
            cursor: pointer;
            font-size: 1.1em; /* Consistent font-size */
            transition: background-color 0.2s ease-out, transform 0.1s ease-out; /* Consistent transition */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* Consistent shadow */
        }

        .add-email-card .email-input-group button:hover {
            background-color: var(--metro-dark-blue); /* Consistent hover */
            transform: translateY(-1px);
        }
        .add-email-card .email-input-group button:active {
            transform: translateY(0); /* Consistent active */
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .add-email-card .email-list-container {
            max-height: 200px; /* Max height for scrollbar */
            overflow-y: auto; /* Enable vertical scrollbar */
            border: 1px solid var(--metro-light-gray); /* Consistent border */
            border-radius: 8px;
            padding: 10px;
            background-color: var(--metro-bg-color); /* Consistent background */
        }

        .add-email-card .email-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--metro-light-gray); /* Consistent border */
        }

        .add-email-card .email-item:last-child {
            border-bottom: none;
        }

        .add-email-card .email-item span {
            font-size: 1em;
            color: var(--metro-text-color); /* Consistent color */
        }

        .add-email-card .email-item .delete-email-btn {
            background: none;
            border: none;
            color: var(--metro-error); /* Consistent color */
            cursor: pointer;
            font-size: 1.1em;
            transition: color 0.2s ease-out; /* Consistent transition */
        }

        .add-email-card .email-item .delete-email-btn:hover {
            color: #C4001A; /* Darker red on hover */
        }

        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 5px; /* Consistent border-radius */
            color: white;
            font-weight: bold;
            z-index: 1001;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            display: none;
            opacity: 0;
            transform: translateY(-20px);
            transition: opacity 0.3s ease-out, transform 0.3s ease-out;
        }

        .notification.show {
            display: block;
            opacity: 1;
            transform: translateY(0);
        }

        .notification.success {
            background-color: var(--metro-success);
        }

        .notification.error {
            background-color: var(--metro-error);
        }

        /* Additional sections for Password Change and Delete Account */
        .profile-section {
            background-color: white;
            border-radius: 8px; /* Consistent border-radius */
            box-shadow: 0 5px 15px rgba(0,0,0,0.1); /* Consistent shadow */
            padding: 30px;
            margin-top: 25px; /* Spacing between cards */
            transition: transform 0.2s ease-out, box-shadow 0.2s ease-out; /* Added transition */
        }
        .profile-section:hover { /* Added hover effect */
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .profile-section h2 {
            font-size: 1.8em; /* Consistent font-size */
            color: var(--metro-text-color); /* Consistent color */
            margin-top: 0;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            font-weight: 300; /* Consistent font-weight */
            border-bottom: 1px solid var(--metro-light-gray); /* Consistent border */
            padding-bottom: 10px; /* Consistent padding */
        }

        .profile-section h2 i {
            margin-right: 10px;
            color: var(--metro-blue); /* Consistent color */
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600; /* Consistent font-weight */
            color: var(--metro-text-color); /* Consistent color */
            font-size: 1.05em; /* Consistent font-size */
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="file"],
        .form-group input[type="date"] {
            width: calc(100% - 20px); /* Consistent width */
            padding: 12px; /* Consistent padding */
            border: 1px solid var(--metro-medium-gray); /* Consistent border */
            border-radius: 3px; /* Consistent border-radius */
            font-size: 1em; /* Consistent font-size */
            background-color: #F9F9F9; /* Consistent background */
            transition: border-color 0.2s ease-out, box-shadow 0.2s ease-out; /* Consistent transition */
        }
        .form-group input[type="text"]:focus,
        .form-group input[type="email"]:focus,
        .form-group input[type="password"]:focus,
        .form-group input[type="date"]:focus { /* Consistent focus */
            border-color: var(--metro-blue);
            box-shadow: 0 0 0 2px rgba(0,120,215,0.3);
            outline: none;
            background-color: #FFFFFF;
        }

        .form-group input[type="file"] {
            border: none;
            padding-left: 0;
            background-color: transparent; /* Ensure no background */
        }

        .profile-button {
            background-color: var(--metro-blue); /* Consistent button style */
            color: white;
            border: none;
            padding: 12px 25px; /* Consistent padding */
            border-radius: 3px; /* Consistent border-radius */
            cursor: pointer;
            font-size: 1.1em; /* Consistent font-size */
            transition: background-color 0.2s ease-out, transform 0.1s ease-out; /* Consistent transition */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* Consistent shadow */
            margin-top: 10px;
        }

        .profile-button:hover {
            background-color: var(--metro-dark-blue); /* Consistent hover */
            transform: translateY(-1px);
        }
        .profile-button:active {
            transform: translateY(0); /* Consistent active */
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .delete-button {
            background-color: var(--metro-error); /* Consistent error color */
        }

        .delete-button:hover {
            background-color: #C4001A; /* Darker red on hover */
        }

        .button-group {
            display: flex;
            justify-content: flex-end; /* Align buttons to the right */
            gap: 10px;
            margin-top: 20px;
        }

        /* New styles for aligning Change Password and Account Actions */
        .profile-actions-grid {
            display: grid;
            grid-template-columns: 1fr 1fr; /* Two columns, equal width */
            gap: 25px; /* Spacing between the two sections */
            margin-top: 25px; /* Spacing from previous section */
        }

        @media (max-width: 768px) {
            .profile-actions-grid {
                grid-template-columns: 1fr; /* Stack on smaller screens */
            }
        }

        /* Modal Styles (Copied from index.php and adapted for profile.php) */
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
            background-color: #FFFFFF; /* Consistent background */
            padding: 30px;
            border-radius: 5px; /* Consistent border-radius */
            box-shadow: 0 8px 25px rgba(0,0,0,0.3); /* Consistent shadow */
            width: 90%;
            max-width: 550px; /* Consistent max-width */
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
            color: var(--metro-dark-gray); /* Consistent color */
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 30px; /* Consistent font-size */
            font-weight: normal; /* Consistent font-weight */
            cursor: pointer;
            transition: color 0.2s ease-out; /* Consistent transition */
        }

        .close-button:hover,
        .close-button:focus {
            color: var(--metro-error); /* Consistent hover color */
        }

        .modal h2 {
            margin-top: 0;
            margin-bottom: 25px; /* Consistent margin */
            color: var(--metro-text-color); /* Consistent color */
            font-size: 2em; /* Consistent font-size */
            font-weight: 300; /* Consistent font-weight */
            border-bottom: 1px solid var(--metro-light-gray); /* Consistent border */
            padding-bottom: 15px; /* Consistent padding */
        }

        .modal label {
            display: block;
            margin-bottom: 10px; /* Consistent margin */
            font-weight: 600; /* Consistent font-weight */
            color: var(--metro-text-color); /* Consistent color */
            font-size: 1.05em; /* Consistent font-size */
        }

        .modal input[type="text"],
        .modal input[type="file"],
        .modal input[type="password"],
        .modal input[type="date"] {
            width: calc(100% - 20px); /* Consistent width */
            padding: 12px; /* Consistent padding */
            margin-bottom: 20px; /* Consistent margin */
            border: 1px solid var(--metro-medium-gray); /* Consistent border */
            border-radius: 3px; /* Consistent border-radius */
            font-size: 1em; /* Consistent font-size */
            color: var(--metro-text-color); /* Consistent color */
            background-color: #F9F9F9; /* Consistent background */
            transition: border-color 0.2s ease-out, box-shadow 0.2s ease-out; /* Consistent transition */
        }
        
        .modal input[type="text"]:focus,
        .modal input[type="password"]:focus,
        .modal input[type="date"]:focus { /* Consistent focus */
            border-color: var(--metro-blue);
            box-shadow: 0 0 0 2px rgba(0,120,215,0.3);
            outline: none;
            background-color: #FFFFFF;
        }
        .modal input[type="file"] {
            border: 1px solid var(--metro-medium-gray); /* Keep border for file input */
            padding: 10px;
            background-color: transparent; /* Ensure no background */
        }

        .modal button {
            background-color: var(--metro-blue); /* Consistent button style */
            color: white;
            border: none;
            padding: 12px 25px; /* Consistent padding */
            border-radius: 3px; /* Consistent border-radius */
            cursor: pointer;
            font-size: 1.1em; /* Consistent font-size */
            transition: background-color 0.2s ease-out, transform 0.1s ease-out; /* Consistent transition */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); /* Consistent shadow */
        }

        .modal button:hover {
            background-color: var(--metro-dark-blue); /* Consistent hover */
            transform: translateY(-1px);
        }
        .modal button:active {
            transform: translateY(0); /* Consistent active */
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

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

        .modal.show .modal-content {
            animation: slideInFromTop 0.3s ease-out forwards;
        }

        /* General button hover/active effects */
        button {
            outline: none;
        }
        button:focus {
            box-shadow: 0 0 0 2px rgba(0,120,215,0.5); /* Focus ring */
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
            <li><a href="members.php"><i class="fas fa-users"></i> Members</a></li> <!-- NEW: Members Link -->
            <li><a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a></li>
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
        <div class="dashboard-header">
            <h1>My Profile Dashboard</h1>
            <div class="user-info">
                <span>Hello <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></span>
                <img src="<?php echo htmlspecialchars($user['profile_picture'] ?? 'img/default_avatar.png'); ?>" alt="User Avatar">
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- My Profile Card -->
            <div class="card profile-card">
                <div class="profile-header-bg"></div>
                <div class="profile-picture-container">
                    <img src="<?php echo htmlspecialchars($user['profile_picture'] ?? 'img/default_avatar.png'); ?>" alt="Profile Picture">
                    <div class="edit-profile-picture-overlay" id="editProfilePictureOverlay">
                        <i class="fas fa-camera"></i>
                    </div>
                    <input type="file" id="profilePictureInput" name="profile_picture_upload" accept="image/*" style="display: none;">
                </div>
                <h3><?php echo htmlspecialchars($user['full_name'] ?? 'Full Name'); ?></h3>
                <p>Welcome to SKMI Cloud Storage</p>

                <div class="profile-info-grid">
                    <div class="profile-info-item">
                        <strong>Username</strong>
                        <span><?php echo htmlspecialchars($user['username'] ?? 'username'); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <strong>Email</strong>
                        <span><?php echo htmlspecialchars($user['email'] ?? 'email@example.com'); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <strong>Phone Number</strong>
                        <span><?php echo htmlspecialchars($user['phone_number'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <strong>Date of Birth</strong>
                        <span><?php echo htmlspecialchars($user['date_of_birth'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <strong>Join Date</strong>
                        <span><?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                    </div>
                    <div class="profile-info-item">
                        <strong>Account Status</strong>
                        <span><?php echo htmlspecialchars($current_account_status); ?></span>
                    </div>
                </div>

                <div class="profile-stats">
                    <div class="profile-stats-item">
                        <strong><?php echo $total_files; ?></strong>
                        <span>Total Files</span>
                    </div>
                    <div class="profile-stats-item">
                        <strong><?php echo formatBytes($usedStorageBytes); ?></strong>
                        <span>Storage Used</span>
                    </div>
                    <div class="profile-stats-item">
                        <strong><?php echo formatBytes($totalStorageGB * 1024 * 1024 * 1024); ?></strong>
                        <span>Total Quota</span>
                    </div>
                </div>

                <div class="profile-actions-buttons">
                    <button class="profile-button" id="editProfileBtn"><i class="fas fa-edit"></i> Edit Profile</button>
                    <button class="profile-button" id="changePasswordBtn"><i class="fas fa-key"></i> Change Password</button>
                    <a href="logout.php" class="profile-button">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                    <form action="profile.php" method="POST" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone and all your files will be permanently deleted!');" style="display: inline-block;">
                        <button type="submit" name="delete_account" class="profile-button delete-button">
                            <i class="fas fa-trash-alt"></i> Delete Account
                        </button>
                    </form>
                </div>
            </div>

            <div class="right-column">
                <!-- Activity History Card -->
                <div class="card activity-card">
                    <div class="card-header">
                        <h2>Activity History</h2>
                    </div>
                    <div class="calendar-filter">
                        <div class="form-group">
                            <label for="startDate">Start Date:</label>
                            <input type="date" id="startDate">
                        </div>
                        <div class="form-group">
                            <label for="endDate">End Date:</label>
                            <input type="date" id="endDate">
                        </div>
                        <button onclick="filterActivityData()">Show Data</button>
                    </div>
                    <div id="filterResult" style="margin-bottom: 20px;"></div>
                    <div class="chart-container">
                        <canvas id="activityLineChart"></canvas>
                    </div>
                    <!-- Detailed activity list -->
                    <div id="activityList" style="max-height: 200px; overflow-y: auto; margin-top: 20px; border-top: 1px solid var(--metro-light-gray); padding-top: 15px;">
                        <h3>Activity Details:</h3>
                        <ul style="list-style: none; padding: 0;">
                            <?php if (!empty($activity_logs)): ?>
                                <?php foreach ($activity_logs as $log): ?>
                                    <li style="margin-bottom: 8px; padding: 5px; background-color: var(--metro-bg-color); border-radius: 5px;">
                                        <strong><?php echo htmlspecialchars($log['activity_type']); ?>:</strong>
                                        <?php echo htmlspecialchars($log['description']); ?>
                                        <span style="float: right; color: var(--metro-dark-gray); font-size: 0.9em;"><?php echo date('d M Y H:i', strtotime($log['timestamp'])); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li>No activity history.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Add Email Card -->
                <div class="card add-email-card" style="margin-top: 25px;">
                    <div class="card-header">
                        <h2>Additional Emails</h2>
                    </div>
                    <form action="profile.php" method="POST" class="email-input-group">
                        <input type="email" name="new_email" placeholder="Enter new email" required>
                        <button type="submit" name="add_email">Add</button>
                    </form>
                    <div class="email-list-container">
                        <ul style="list-style: none; padding: 0;">
                            <?php if (!empty($additional_emails)): ?>
                                <?php foreach ($additional_emails as $email_item): ?>
                                    <li class="email-item">
                                        <span><?php echo htmlspecialchars($email_item['email']); ?></span>
                                        <form action="profile.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this email?');">
                                            <input type="hidden" name="email_id_to_delete" value="<?php echo $email_item['id']; ?>">
                                            <button type="submit" name="delete_additional_email" class="delete-email-btn" title="Delete this email">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <!-- Display primary email as well -->
                            <li class="email-item" style="font-weight: bold; background-color: var(--metro-light-gray); border-radius: 5px; padding: 10px;">
                                <span><?php echo htmlspecialchars($user['email']); ?> (Primary Email)</span>
                                <i class="fas fa-check-circle" style="color: var(--metro-success);"></i>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="customNotification" class="notification"></div>

    <!-- Change Password Modal -->
    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2><i class="fas fa-key"></i> Change Password</h2>
            <form id="changePasswordForm" action="profile.php" method="POST">
                <input type="hidden" name="change_password_ajax" value="1">
                <div class="form-group">
                    <label for="modal_old_password">Old Password:</label>
                    <input type="password" id="modal_old_password" name="old_password" required>
                </div>
                <div class="form-group">
                    <label for="modal_new_password">New Password:</label>
                    <input type="password" id="modal_new_password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label for="modal_confirm_new_password">Confirm New Password:</label>
                    <input type="password" id="modal_confirm_new_password" name="confirm_new_password" required>
                </div>
                <button type="submit" class="profile-button">Save New Password</button>
            </form>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div id="editProfileModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <h2><i class="fas fa-edit"></i> Edit Profile</h2>
            <form id="editProfileForm" action="profile.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="edit_profile_submit" value="1">
                <div class="form-group">
                    <label for="edit_full_name">Full Name:</label>
                    <input type="text" id="edit_full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_phone_number">Phone Number:</label>
                    <input type="text" id="edit_phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="edit_date_of_birth">Date of Birth:</label>
                    <input type="date" id="edit_date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="edit_profile_picture">Profile Picture:</label>
                    <input type="file" id="edit_profile_picture" name="profile_picture" accept="image/*">
                    <small>Current: <a href="<?php echo htmlspecialchars($user['profile_picture'] ?? 'img/default_avatar.png'); ?>" target="_blank"><?php echo basename($user['profile_picture'] ?? 'default_avatar.png'); ?></a></small>
                </div>
                <button type="submit" class="profile-button">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
        // Data aktivitas dari PHP
        const allActivityLogs = <?php echo json_encode($activity_logs); ?>; // Store all logs for frontend filtering
        let chartLabels = [];
        let chartData = [];

        let activityChart; // Global variable for Chart.js instance

        // Function to initialize or update the chart
        function updateChart(labels, data) {
            if (activityChart) {
                activityChart.data.labels = labels;
                activityChart.data.datasets[0].data = data;
                activityChart.update();
            } else {
                const ctx = document.getElementById('activityLineChart').getContext('2d');
                activityChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Number of Activities',
                            data: data,
                            borderColor: 'var(--metro-blue)', // Consistent color
                            backgroundColor: 'rgba(0, 120, 215, 0.1)', // Consistent color
                            tension: 0.3,
                            fill: true,
                            pointBackgroundColor: 'var(--metro-blue)', // Consistent color
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                labels: {
                                    color: 'var(--metro-text-color)' // Consistent color
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Count',
                                    color: 'var(--metro-text-color)' // Consistent color
                                },
                                ticks: {
                                    precision: 0,
                                    color: 'var(--metro-dark-gray)' // Consistent color
                                },
                                grid: {
                                    color: 'var(--metro-light-gray)' // Consistent color
                                }
                            },
                            x: {
                                title: {
                                    display: true,
                                    text: 'Date',
                                    color: 'var(--metro-text-color)' // Consistent color
                                },
                                ticks: {
                                    color: 'var(--metro-dark-gray)' // Consistent color
                                },
                                grid: {
                                    color: 'var(--metro-light-gray)' // Consistent color
                                }
                            }
                        }
                    }
                });
            }
        }

        // Function to process log data into chart format
        function processLogsForChart(logs) {
            const dailyCounts = {};
            logs.forEach(log => {
                const date = new Date(log.timestamp).toISOString().split('T')[0]; // Format YYYY-MM-DD
                dailyCounts[date] = (dailyCounts[date] || 0) + 1;
            });

            const sortedDates = Object.keys(dailyCounts).sort();
            const labels = sortedDates;
            const data = sortedDates.map(date => dailyCounts[date]);

            return { labels, data };
        }

        // Helper function to format bytes (replicate from PHP's formatBytes)
        function formatBytes(bytes, precision = 2) {
            const units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
            bytes = Math.max(bytes, 0);
            const pow = Math.floor((bytes ? Math.log(bytes) : 0) / Math.log(1024));
            const p = Math.min(pow, units.length - 1);
            bytes /= (1 << (10 * p));
            return bytes.toFixed(precision) + ' ' + units[p];
        }

        document.addEventListener('DOMContentLoaded', function() {
            const customNotification = document.getElementById('customNotification');
            // const smsAlertsToggle = document.getElementById('smsAlertsToggle'); // Dihapus
            const startDateInput = document.getElementById('startDate');
            const endDateInput = document.getElementById('endDate');
            const filterResultDiv = document.getElementById('filterResult');
            const activityListUl = document.querySelector('#activityList ul'); // Get the <ul> element for activity list

            // Elements for profile edit and profile picture
            const profilePictureContainer = document.querySelector('.profile-picture-container');
            const profilePictureInput = document.getElementById('profilePictureInput');
            const editProfileBtn = document.getElementById('editProfileBtn');
            const changePasswordBtn = document.getElementById('changePasswordBtn'); // Get the change password button

            // Modal elements
            const changePasswordModal = document.getElementById('changePasswordModal');
            const changePasswordForm = document.getElementById('changePasswordForm');
            const editProfileModal = document.getElementById('editProfileModal'); // NEW: Edit Profile Modal
            const editProfileForm = document.getElementById('editProfileForm'); // NEW: Edit Profile Form
            const closeButtons = document.querySelectorAll('.close-button'); // General close buttons for all modals

            function showNotification(message, type) {
                customNotification.textContent = message;
                customNotification.className = 'notification show ' + type;
                setTimeout(() => {
                    customNotification.classList.remove('show');
                }, 3000);
            }

            <?php if (!empty($notification_message)): ?>
                showNotification('<?php echo $notification_message; ?>', '<?php echo $notification_type; ?>');
            <?php endif; ?>

            // Bagian ini dihapus karena SMS alerts activation dihapus
            // if (smsAlertsToggle) {
            //     smsAlertsToggle.addEventListener('change', function() {
            //         if (this.checked) {
            //             console.log('SMS alerts activated');
            //         } else {
            //             console.log('SMS alerts deactivated');
            //         }
            //     });
            // }

            // Initialize chart with all activity data when page loads
            const initialChartData = processLogsForChart(allActivityLogs);
            chartLabels = initialChartData.labels;
            chartData = initialChartData.data;
            updateChart(chartLabels, chartData);

            // Calendar filter function
            window.filterActivityData = function() {
                const startDate = startDateInput.value;
                const endDate = endDateInput.value;

                if (!startDate || !endDate) {
                    showNotification("Please select both dates!", "error");
                    return;
                }

                const startDateTime = new Date(startDate + 'T00:00:00');
                const endDateTime = new Date(endDate + 'T23:59:59'); // End of the day

                if (startDateTime > endDateTime) {
                    showNotification("Start date cannot be later than end date.", "error");
                    return;
                }

                filterResultDiv.textContent = `Showing data from ${startDate} to ${endDate}`;

                const filteredLogs = allActivityLogs.filter(log => {
                    const logTimestamp = new Date(log.timestamp);
                    return logTimestamp >= startDateTime && logTimestamp <= endDateTime;
                });

                const filteredChartData = processLogsForChart(filteredLogs);
                updateChart(filteredChartData.labels, filteredChartData.data);

                // Update detailed activity list
                activityListUl.innerHTML = ''; // Clear existing list
                if (filteredLogs.length === 0) {
                    activityListUl.innerHTML = '<li>No activity within this date range.</li>';
                } else {
                    filteredLogs.sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp)); // Sort newest to oldest
                    filteredLogs.forEach(log => {
                        const li = document.createElement('li');
                        li.style.marginBottom = '8px';
                        li.style.padding = '5px';
                        li.style.backgroundColor = 'var(--metro-bg-color)'; // Consistent background
                        li.style.borderRadius = '5px';
                        li.innerHTML = `
                            <strong>${log.activity_type}:</strong>
                            ${log.description}
                            <span style="float: right; color: var(--metro-dark-gray); font-size: 0.9em;">${new Date(log.timestamp).toLocaleString('en-US', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</span>
                        `;
                        activityListUl.appendChild(li);
                    });
                }
            };

            // Open Edit Profile Modal
            editProfileBtn.addEventListener('click', () => {
                // Populate form fields with current user data
                document.getElementById('edit_full_name').value = "<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>";
                document.getElementById('edit_phone_number').value = "<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>";
                document.getElementById('edit_date_of_birth').value = "<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>";
                editProfileModal.classList.add('show'); // Use class 'show'
            });

            // Open Change Password Modal
            changePasswordBtn.addEventListener('click', () => {
                changePasswordModal.classList.add('show'); // Use class 'show'
                // Clear form fields when opening
                changePasswordForm.reset();
            });

            // Close Modals
            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    changePasswordModal.classList.remove('show'); // Use class 'show'
                    editProfileModal.classList.remove('show'); // Use class 'show'
                });
            });

            window.addEventListener('click', (event) => {
                if (event.target == changePasswordModal) {
                    changePasswordModal.classList.remove('show');
                }
                if (event.target == editProfileModal) {
                    editProfileModal.classList.remove('show');
                }
            });

            // Handle Change Password Form Submission via AJAX
            changePasswordForm.addEventListener('submit', async function(e) {
                e.preventDefault(); // Prevent default form submission

                const formData = new FormData(this);
                
                try {
                    const response = await fetch(this.action, {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        showNotification(result.message, 'success');
                        changePasswordModal.classList.remove('show'); // Close modal on success
                        this.reset(); // Clear the form
                    } else {
                        showNotification(result.message, 'error');
                    }
                } catch (error) {
                    console.error('Error changing password:', error);
                    showNotification('An error occurred while changing password.', 'error');
                }
            });

            // Handle Edit Profile Form Submission via AJAX
            editProfileForm.addEventListener('submit', async function(e) {
                e.preventDefault(); // Prevent default form submission

                const formData = new FormData(this);
                
                try {
                    const response = await fetch(this.action, {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        showNotification(result.message, 'success');
                        editProfileModal.classList.remove('show'); // Close modal on success
                        location.reload(); // Reload page to reflect changes
                    } else {
                        showNotification(result.message, 'error');
                    }
                } catch (error) {
                    console.error('Error updating profile:', error);
                    showNotification('An error occurred while updating profile.', 'error');
                }
            });

            // Handle profile picture click to trigger file input
            profilePictureContainer.addEventListener('click', () => {
                profilePictureInput.click();
            });

            // Handle file input change for profile picture upload (directly from profile card)
            profilePictureInput.addEventListener('change', async function() {
                if (this.files.length === 0) {
                    return;
                }
                const file = this.files[0];
                const formData = new FormData();
                formData.append('profile_picture', file);
                formData.append('edit_profile_submit', '1'); // Indicate this is an edit profile action
                // Send current full name, phone number, and date of birth to avoid overwriting
                formData.append('full_name', "<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>");
                formData.append('phone_number', "<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>");
                formData.append('date_of_birth', "<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>");

                try {
                    const response = await fetch('profile.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        showNotification(result.message, 'success');
                        location.reload(); // Reload to reflect changes
                    } else {
                        showNotification(result.message, 'error');
                    }
                } catch (error) {
                    console.error('Error uploading profile picture:', error);
                    showNotification('An error occurred while uploading profile picture.', 'error');
                }
            });
        });
    </script>
</body>
</html>
