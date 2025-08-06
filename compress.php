<?php
include 'config.php'; // Ensure this points to your database configuration file
include 'functions.php'; // Include functions.php for logActivity

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

// Function to get the full path of a file/folder by ID
function getFullPath($conn, $id, $type) {
    $baseUploadDir = 'uploads/'; // Adjust to your upload directory
    if ($type === 'folder') {
        $folderPath = getFolderPath($conn, $id); // This function is already in functions.php
        return $baseUploadDir . $folderPath;
    } elseif ($type === 'file') {
        $stmt = $conn->prepare("SELECT file_path FROM files WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $file = $result->fetch_assoc();
        $stmt->close();
        return $file ? $file['file_path'] : null;
    }
    return null;
}

// Function to compress to ZIP using ZipArchive (PHP Native)
function compressToZip($filesToArchive, $destination) {
    $zip = new ZipArchive();
    if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        return ['success' => false, 'message' => "Failed to open ZIP file: " . $destination];
    }

    foreach ($filesToArchive as $itemPath) {
        // Get the base name of the item (file or folder) to be added to the archive
        $baseItemName = basename($itemPath);

        if (is_file($itemPath)) {
            $zip->addFile($itemPath, $baseItemName);
        } elseif (is_dir($itemPath)) {
            // Add folder and its contents recursively
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($itemPath, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $file) {
                // Get the relative path of the current file/directory within the itemPath
                $relativePath = substr($file->getPathname(), strlen($itemPath) + 1);
                if ($file->isDir()) {
                    $zip->addEmptyDir($baseItemName . '/' . $relativePath);
                } else {
                    $zip->addFile($file->getPathname(), $baseItemName . '/' . $relativePath);
                }
            }
        }
    }

    $zip->close();
    return file_exists($destination) ? ['success' => true, 'message' => "Successfully created ZIP: " . basename($destination)] : ['success' => false, 'message' => "Failed to create ZIP."];
}

// Function to compress using shell commands
function compressShell($sourcePaths, $outputFile, $format) {
    // IMPORTANT:
    // For these commands to work, the respective tools (tar, 7z, rar, mkisofs, cabarc, arj)
    // must be installed on your server and accessible via the system's PATH.
    // If they are not in PATH, you must provide the full path to the executable, e.g., '/usr/bin/7z' or 'C:\Program Files\7-Zip\7z.exe'.
    // Replace the placeholders below with the actual paths on your server if needed.

    // Example paths (adjust for your OS and installation):
    $command_7z = '7z'; // e.g., '/usr/bin/7z' on Linux, 'C:\Program Files\7-Zip\7z.exe' on Windows
    $command_rar = 'rar'; // e.g., '/usr/bin/rar' on Linux, 'C:\Program Files\WinRAR\Rar.exe' on Windows
    $command_mkisofs = 'mkisofs'; // e.g., '/usr/bin/mkisofs' on Linux, 'C:\Program Files\cdrtools\mkisofs.exe' on Windows
    $command_cabarc = 'cabarc'; // Windows only: 'C:\Windows\System32\cabarc.exe'
    $command_arj = 'arj'; // e.g., '/usr/bin/arj' on Linux, 'C:\Program Files\ARJ\arj.exe' on Windows

    // Escape each source path individually
    $escapedSources = array_map('escapeshellarg', $sourcePaths);
    $sourceString = implode(' ', $escapedSources); // Join them for the command

    $escapedOutput = escapeshellarg($outputFile);

    $cmd = '';
    switch ($format) {
        case 'tar':
            $cmd = "tar -cf $escapedOutput $sourceString";
            break;
        case 'gz':
            $cmd = "tar -czf $escapedOutput $sourceString";
            break;
        case 'bz2':
            $cmd = "tar -cjf $escapedOutput $sourceString";
            break;
        case 'xz':
            $cmd = "tar -cJf $escapedOutput $sourceString";
            break;
        case '7z':
            // 7z syntax: 7z a <archive_name> <files_to_add>
            $cmd = "$command_7z a $escapedOutput $sourceString";
            break;
        case 'rar':
            // rar syntax: rar a <archive_name> <files_to_add>
            $cmd = "$command_rar a $escapedOutput $sourceString";
            break;
        case 'iso':
            // mkisofs syntax: mkisofs -o <output.iso> <source_dir>
            // This is tricky for multiple files/folders. mkisofs typically works best with a single directory as input.
            // For multiple files/folders, they usually need to be within a single root directory first.
            // This implementation will only use the first source path.
            $cmd = "$command_mkisofs -o $escapedOutput " . $escapedSources[0];
            break;
        case 'cab':
            // cabarc syntax: cabarc n <archive.cab> <files>
            // Note: cabarc might require specific paths or a list file for multiple items.
            // This is a simplified command.
            $cmd = "$command_cabarc n $escapedOutput $sourceString";
            break;
        case 'arj':
            // arj syntax: arj a <archive.arj> <files>
            $cmd = "$command_arj a $escapedOutput $sourceString";
            break;
        default:
            return ['success' => false, 'message' => "Format '$format' is not supported."];
    }

    // Execute the command and capture output/errors
    $output = [];
    $return_var = 0;
    exec($cmd . " 2>&1", $output, $return_var);
    $resultOutput = implode("\n", $output);

    if ($return_var === 0 && file_exists($outputFile)) {
        return ['success' => true, 'message' => "Successfully compressed to $format format: " . basename($outputFile)];
    } else {
        return ['success' => false, 'message' => "Failed to compress to $format format. Output: " . $resultOutput];
    }
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $selectedItems = $data['items'] ?? [];
    $format = $data['format'] ?? 'zip';
    $currentFolderId = $data['current_folder_id']; // Get current folder ID from request

    if (empty($selectedItems)) {
        echo json_encode(['success' => false, 'message' => 'No items selected for archiving.']);
        exit;
    }

    $filesToArchive = [];
    $itemNames = [];
    foreach ($selectedItems as $item) {
        $fullPath = getFullPath($conn, $item['id'], $item['type']);
        if ($fullPath && file_exists($fullPath)) {
            $filesToArchive[] = $fullPath;
            $itemNames[] = basename($fullPath);
        } else {
            // Log or handle cases where file/folder is not found
            error_log("Item not found or path invalid: ID " . $item['id'] . ", Type " . $item['type']);
        }
    }

    if (empty($filesToArchive)) {
        echo json_encode(['success' => false, 'message' => 'Selected items not found on server or are invalid.']);
        exit;
    }

    // Determine the output directory for the archive
    $archiveOutputDir = 'uploads/';
    if ($currentFolderId) {
        $folderPath = getFolderPath($conn, $currentFolderId);
        if ($folderPath) {
            $archiveOutputDir .= $folderPath . '/';
        }
        // Ensure the directory exists
        if (!is_dir($archiveOutputDir)) {
            mkdir($archiveOutputDir, 0777, true);
        }
    }

    // Generate a unique name for the archive file
    $archiveNameBase = 'archive_' . date('Ymd_His');
    $archiveExtension = $format;
    if (in_array($format, ['gz', 'bz2', 'xz'])) {
        $archiveExtension = 'tar.' . $format; // For tar.gz, tar.bz2, tar.xz
    }
    $outputFile = $archiveOutputDir . $archiveNameBase . '.' . $archiveExtension;

    $result = [];
    if ($format === 'zip') {
        $result = compressToZip($filesToArchive, $outputFile);
    } else {
        $result = compressShell($filesToArchive, $outputFile, $format);
    }

    if ($result['success']) {
        // Log activity
        $userId = $_SESSION['user_id'];
        $description = "Archived " . implode(', ', $itemNames) . " to " . basename($outputFile) . " (Format: $format)";
        logActivity($conn, $userId, 'archive', $description);

        // Add the archived file to the database
        $archiveFileName = basename($outputFile);
        $archiveFileSize = filesize($outputFile);
        $archiveFileType = $archiveExtension; // Store the full extension as type

        $stmt = $conn->prepare("INSERT INTO files (folder_id, file_name, file_path, file_size, file_type, uploaded_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("issss", $currentFolderId, $archiveFileName, $outputFile, $archiveFileSize, $archiveFileType);
        if ($stmt->execute()) {
            $result['message'] .= " and successfully added to database.";
        } else {
            $result['message'] .= " but failed to add to database: " . $stmt->error;
            $result['success'] = false; // Mark as failure if DB insertion fails
        }
        $stmt->close();
    }

    echo json_encode($result);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>
