<?php
include 'config.php';
include 'functions.php';

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user information to display in the header
$stmt = $conn->prepare("SELECT username, full_name, profile_picture FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$stmt->close();

$fileId = isset($_GET['file_id']) ? (int)$_GET['file_id'] : 0;

$file = null;
if ($fileId > 0) {
    $stmt = $conn->prepare("SELECT file_name, file_path, file_size, file_type, uploaded_at FROM files WHERE id = ?");
    $stmt->bind_param("i", $fileId);
    $stmt->execute();
    $result = $stmt->get_result();
    $file = $result->fetch_assoc();
    $stmt->close();
}

if (!$file) {
    header('Location: index.php?error=file_not_found');
    exit();
}

$fileName = $file['file_name'];
$filePath = $file['file_path'];
$fileType = strtolower($file['file_type']);
$fullFilePath = __DIR__ . '/' . $filePath;
$fileSize = $file['file_size'];
$uploadedAt = $file['uploaded_at'];

$documentExtensions = ['doc', 'docx', 'pdf', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'odt', 'odp', 'rtf', 'md', 'log', 'csv', 'tex'];
$audioExtensions = ['mp3', 'wav', 'aac', 'ogg', 'flac', 'm4a', 'alac', 'wma', 'opus', 'amr', 'mid'];
$videoExtensions = ['mp4', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'webm', '3gp', 'm4v', 'mpg', 'mpeg', 'ts', 'ogv'];
$imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg', 'tiff'];
$codeExtensions = ['html', 'htm', 'css', 'js', 'php', 'py', 'java', 'json', 'xml', 'ts', 'tsx', 'jsx', 'vue', 'cpp', 'c', 'cs', 'rb', 'go', 'swift', 'sql', 'sh', 'bat', 'ini', 'yml', 'yaml', 'pl', 'r'];
$archiveExtensions = ['zip', 'rar', '7z', 'tar', 'gz', 'bz2', 'xz', 'iso', 'cab', 'arj'];

$fileCategory = 'other';
if (in_array($fileType, $documentExtensions)) {
    $fileCategory = 'document';
} elseif (in_array($fileType, $audioExtensions)) {
    $fileCategory = 'audio';
} elseif (in_array($fileType, $videoExtensions)) {
    $fileCategory = 'video';
} elseif (in_array($fileType, $imageExtensions)) {
    $fileCategory = 'image';
} elseif (in_array($fileType, $codeExtensions)) {
    $fileCategory = 'code';
} elseif (in_array($fileType, $archiveExtensions)) {
    $fileCategory = 'archive';
}

$fileIconClass = getFileIconClassPhp($fileName);
list($faClass, $extClass) = explode(' ', $fileIconClass);

// For breadcrumbs
$currentFolderId = null;
$breadcrumbs = [];
$stmtParent = $conn->prepare("SELECT folder_id FROM files WHERE id = ?");
$stmtParent->bind_param("i", $fileId);
$stmtParent->execute();
$resultParent = $stmtParent->get_result();
if ($parentData = $resultParent->fetch_assoc()) {
    $currentFolderId = $parentData['folder_id'];
}
$stmtParent->close();

if ($currentFolderId) {
    $path = [];
    $tempFolderId = $currentFolderId;
    while ($tempFolderId !== NULL) {
        $stmt = $conn->prepare("SELECT id, folder_name, parent_id FROM folders WHERE id = ?");
        $stmt->bind_param("i", $tempFolderId);
        $stmt->execute();
        $result = $stmt->get_result();
        $folder = $result->fetch_assoc();
        if ($folder) {
            array_unshift($path, ['id' => $folder['id'], 'name' => $folder['folder_name']]);
            $tempFolderId = $folder['parent_id'];
        } else {
            $currentFolderId = NULL;
            break;
        }
    }
    $breadcrumbs = $path;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>File Preview : <?php echo htmlspecialchars($fileName); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?php if ($fileCategory === 'code'): ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/vs2015.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/php.min.js"></script>
    <script>hljs.highlightAll();</script>
    <?php endif; ?>
    <style>
        :root {
            --metro-blue: #0078D7;
            --metro-dark-blue: #0056b3;
            --metro-light-gray: #E1E1E1;
            --metro-medium-gray: #C8C8C8;
            --metro-dark-gray: #666666;
            --metro-text-color: #333333;
            --metro-bg-color: #F0F0F0;
            --metro-success: #4CAF50;
            --metro-error: #E81123;
            --metro-warning: #FF8C00;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            background-color: var(--metro-bg-color);
            color: var(--metro-text-color);
            padding: 0;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .header-sticky {
            position: sticky;
            top: 0;
            z-index: 1000;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: transform 0.3s ease-in-out;
        }
        
        .header-sticky h1 {
            margin: 0;
            font-size: 1.8em;
            font-weight: 300;
            color: var(--metro-text-color);
            display: flex;
            align-items: center;
        }

        .header-sticky h1 i {
            margin-right: 15px;
            color: var(--metro-blue);
        }

        .profile-container {
            display: flex;
            align-items: center;
        }

        .profile-container .profile-image {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-left: 15px;
            border: 2px solid var(--metro-light-gray);
            transition: border-color 0.3s ease-in-out;
        }
        
        .profile-container .profile-image:hover {
            border-color: var(--metro-blue);
        }

        .profile-container .username {
            font-weight: 600;
            color: var(--metro-text-color);
            font-size: 1em;
            text-decoration: none;
            transition: color 0.3s ease-in-out;
        }
        
        .profile-container .username:hover {
            color: var(--metro-blue);
        }

        .main-container {
            display: flex;
            flex-grow: 1;
            overflow: hidden;
            padding: 20px;
        }

        .preview-pane {
            flex: 3;
            background-color: #fff;
            margin-right: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 20px;
            overflow-y: auto;
            position: relative;
            animation: fadeIn 0.5s ease-out;
        }

        .file-info-pane {
            flex: 1;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 20px;
            animation: slideInRight 0.5s ease-out;
        }

        .file-info-pane h3 {
            margin-top: 0;
            font-weight: 600;
            font-size: 1.2em;
            color: var(--metro-text-color);
            border-bottom: 2px solid var(--metro-light-gray);
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .file-info-item {
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .file-info-item strong {
            display: block;
            font-size: 0.9em;
            color: var(--metro-dark-gray);
            margin-bottom: 5px;
        }

        .file-info-item span {
            display: block;
            font-size: 1em;
            color: var(--metro-text-color);
            word-wrap: break-word;
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--metro-text-color);
            text-decoration: none;
            font-size: 1.1em;
            font-weight: 400;
            margin-bottom: 20px;
            transition: color 0.2s ease-in-out, transform 0.2s ease-in-out;
        }
        
        .back-button:hover {
            color: var(--metro-blue);
            transform: translateX(-5px);
        }
        
        .back-button i {
            margin-right: 8px;
            font-size: 1.2em;
        }

        .preview-content {
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
            min-height: 500px;
            position: relative; /* Added for zoom controls positioning */
        }
        
        .preview-content img {
            max-width: 100%;
            max-height: 70vh;
            object-fit: contain;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transform-origin: center center; /* Added for zoom */
            transition: transform 0.1s ease-out; /* Added for smooth zoom */
        }

        .preview-content video, .preview-content audio {
            width: 100%;
            max-width: 800px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transform-origin: center center; /* Added for zoom */
            transition: transform 0.1s ease-out; /* Added for smooth zoom */
        }
        
        .preview-content pre {
            background-color: var(--metro-bg-color);
            padding: 20px;
            border-radius: 5px;
            text-align: left;
            white-space: pre-wrap;
            word-break: break-all;
            width: 100%;
            box-sizing: border-box;
            max-height: 70vh;
            overflow-y: auto;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
            transform-origin: top left; /* Added for zoom */
            transition: transform 0.1s ease-out; /* Added for smooth zoom */
        }

        .preview-content pre code {
            font-family: 'Consolas', 'Courier New', Courier, monospace;
            font-size: 0.9em;
        }
        
        .general-file-info {
            background-color: var(--metro-light-gray);
            color: var(--metro-dark-gray);
            padding: 30px;
            border-radius: 5px;
            text-align: center;
            animation: fadeIn 0.5s ease-out;
        }

        .general-file-info .icon {
            font-size: 48px;
            color: var(--metro-blue);
            margin-bottom: 20px;
        }
        
        .general-file-info p {
            font-size: 1.1em;
            font-weight: 400;
        }

        .download-button {
            display: inline-flex;
            align-items: center;
            padding: 12px 24px;
            background-color: var(--metro-blue);
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            transition: background-color 0.2s ease-out, transform 0.2s ease-out;
            margin-top: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .download-button:hover {
            background-color: var(--metro-dark-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .download-button i {
            margin-right: 10px;
        }
        
        .pdf-viewer {
            width: 100%;
            height: 70vh;
            border: none;
            transform-origin: center center; /* Added for zoom */
            transition: transform 0.1s ease-out; /* Added for smooth zoom */
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideInRight {
            from { transform: translateX(20px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .breadcrumbs {
            margin-bottom: 20px;
            font-size: 0.9em;
        }
        .breadcrumbs a {
            color: var(--metro-dark-gray);
            text-decoration: none;
            transition: color 0.2s ease-in-out;
        }
        .breadcrumbs a:hover {
            color: var(--metro-blue);
            text-decoration: underline;
        }
        .breadcrumbs span {
            color: var(--metro-dark-gray);
            margin: 0 5px;
        }

        /* Zoom Controls */
        .zoom-controls {
            position: absolute;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 10;
        }

        .zoom-button {
            background-color: var(--metro-blue);
            color: #fff;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            font-size: 1.2em;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: background-color 0.2s ease-out, transform 0.2s ease-out;
        }

        .zoom-button:hover {
            background-color: var(--metro-dark-blue);
            transform: scale(1.05);
        }
    </style>
</head>
<body>

<header class="header-sticky">
    <h1><i class="fas fa-file-alt"></i>File Preview</h1>
    <div class="profile-container">
        <a href="profile.php" class="username">
            <?php echo htmlspecialchars($user['full_name'] ?? $user['username'] ?? 'User'); ?>
        </a>
        <a href="profile.php">
            <img src="<?php echo htmlspecialchars($user['profile_picture'] ?? 'img/default_avatar.png'); ?>" alt="Profile Picture" class="profile-image">
        </a>
    </div>
</header>

<div class="main-container">
    <div class="preview-pane">
        <div class="breadcrumbs">
            <a href="index.php"><i class="fas fa-home"></i> Home</a>
            <?php foreach ($breadcrumbs as $crumb): ?>
                <span>/</span><a href="index.php?folder=<?php echo htmlspecialchars($crumb['id']); ?>"><?php echo htmlspecialchars($crumb['name']); ?></a>
            <?php endforeach; ?>
            <span>/</span><span><?php echo htmlspecialchars($fileName); ?></span>
        </div>
        <a href="index.php<?php echo $currentFolderId ? '?folder=' . htmlspecialchars($currentFolderId) : ''; ?>" class="back-button">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <div class="preview-content">
            <?php
            $zoomableCategories = ['image', 'document', 'video', 'code'];
            $isZoomable = in_array($fileCategory, $zoomableCategories);

            if ($isZoomable && $fileCategory !== 'archive') {
                echo '<div class="zoom-controls">';
                echo '<button class="zoom-button" id="zoomOutBtn"><i class="fas fa-minus"></i></button>';
                echo '<button class="zoom-button" id="zoomInBtn"><i class="fas fa-plus"></i></button>';
                echo '</div>';
            }
            ?>

            <?php if ($fileCategory === 'image'): ?>
                <img id="previewElement" src="<?php echo htmlspecialchars($filePath); ?>" alt="<?php echo htmlspecialchars($fileName); ?>">
            <?php elseif ($fileCategory === 'audio'): ?>
                <audio id="previewElement" controls autoplay>
                    <source src="<?php echo htmlspecialchars($filePath); ?>" type="audio/<?php echo htmlspecialchars($fileType); ?>">
                    Your browser does not support the audio element.
                </audio>
            <?php elseif ($fileCategory === 'video'): ?>
                <video id="previewElement" controls autoplay>
                    <source src="<?php echo htmlspecialchars($filePath); ?>" type="video/<?php echo htmlspecialchars($fileType); ?>">
                    Your browser does not support the video tag.
                </video>
            <?php elseif ($fileCategory === 'document' && $fileType === 'pdf'): ?>
                <iframe id="previewElement" src="<?php echo htmlspecialchars($filePath); ?>" class="pdf-viewer"></iframe>
            <?php elseif ($fileCategory === 'code' && file_exists($fullFilePath)): ?>
                <pre id="previewElement"><code class="language-<?php echo htmlspecialchars($fileType); ?>"><?php echo htmlspecialchars(file_get_contents($fullFilePath)); ?></code></pre>
            <?php elseif ($fileCategory === 'archive'): ?>
                <div class="general-file-info">
                    <i class="fas fa-archive icon"></i>
                    <p>Previewing the contents of the archive file <strong><?php echo strtoupper($fileType); ?></strong> is not supported.</p>
                    <p>Please download the file to view its contents.</p>
                    <a href="download.php?file=<?php echo urlencode($filePath); ?>&new_filename=<?php echo urlencode($fileName); ?>" download="<?php echo htmlspecialchars($fileName); ?>" class="download-button">
                        <i class="fas fa-download"></i> Download File
                    </a>
                </div>
            <?php else: ?>
                <div class="general-file-info">
                    <i class="fas fa-exclamation-circle icon"></i>
                    <p>Preview for file type <strong><?php echo strtoupper($fileType); ?></strong> is not supported.</p>
                    <p>Please download the file to open it.</p>
                    <a href="download.php?file=<?php echo urlencode($filePath); ?>&new_filename=<?php echo urlencode($fileName); ?>" download="<?php echo htmlspecialchars($fileName); ?>" class="download-button">
                        <i class="fas fa-download"></i> Download File
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="file-info-pane">
        <h3>File Details</h3>
        <div class="file-info-item">
            <strong>File Name</strong>
            <span><?php echo htmlspecialchars($fileName); ?></span>
        </div>
        <div class="file-info-item">
            <strong>File Size</strong>
            <span><?php echo htmlspecialchars(formatBytes($fileSize)); ?></span>
        </div>
        <div class="file-info-item">
            <strong>File Type</strong>
            <span><?php echo htmlspecialchars(strtoupper($fileType)); ?></span>
        </div>
        <div class="file-info-item">
            <strong>Uploaded At</strong>
            <span><?php echo htmlspecialchars($uploadedAt); ?></span>
        </div>
        <a href="download.php?file=<?php echo urlencode($filePath); ?>&new_filename=<?php echo urlencode($fileName); ?>" download="<?php echo htmlspecialchars($fileName); ?>" class="download-button" style="width: 100%; box-sizing: border-box;">
            <i class="fas fa-download"></i> Download
        </a>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const previewElement = document.getElementById('previewElement');
        const zoomInBtn = document.getElementById('zoomInBtn');
        const zoomOutBtn = document.getElementById('zoomOutBtn');
        let currentZoom = 1.0;
        const zoomStep = 0.1;
        const minZoom = 0.5;
        const maxZoom = 3.0;

        function applyZoom() {
            if (previewElement) {
                // For images, videos, audio, and PDFs (iframe)
                if (previewElement.tagName === 'IMG' || previewElement.tagName === 'VIDEO' || previewElement.tagName === 'AUDIO' || previewElement.tagName === 'IFRAME') {
                    previewElement.style.transform = `scale(${currentZoom})`;
                }
                // For code previews (pre tag)
                else if (previewElement.tagName === 'PRE') {
                    // Zooming pre tag directly might cause overflow issues.
                    // Instead, we can adjust font-size or use transform for the code element inside.
                    const codeElement = previewElement.querySelector('code');
                    if (codeElement) {
                        codeElement.style.fontSize = `${0.9 * currentZoom}em`; // Adjust base font size as needed
                    }
                }
            }
        }

        if (zoomInBtn && zoomOutBtn) {
            zoomInBtn.addEventListener('click', function() {
                if (currentZoom < maxZoom) {
                    currentZoom += zoomStep;
                    applyZoom();
                }
            });

            zoomOutBtn.addEventListener('click', function() {
                if (currentZoom > minZoom) {
                    currentZoom -= zoomStep;
                    applyZoom();
                }
            });
        }
    });
</script>

</body>
</html>
<?php $conn->close(); ?>
