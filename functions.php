<?php

// Fungsi untuk mendapatkan kelas ikon file berdasarkan ekstensi
function getFileIconClassPhp($fileName) {
    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
    $ext = strtolower($ext);

    $iconClasses = [
        // Documents
        'pdf' => 'fa-file-pdf',
        'doc' => 'fa-file-word',
        'docx' => 'fa-file-word',
        'xls' => 'fa-file-excel',
        'xlsx' => 'fa-file-excel',
        'ppt' => 'fa-file-powerpoint',
        'pptx' => 'fa-file-powerpoint',
        'txt' => 'fa-file-alt',
        'rtf' => 'fa-file-alt',
        'md' => 'fa-file-alt',
        'csv' => 'fa-file-csv',
        
        // Images
        'jpg' => 'fa-file-image',
        'jpeg' => 'fa-file-image',
        'png' => 'fa-file-image',
        'gif' => 'fa-file-image',
        'bmp' => 'fa-file-image',
        'webp' => 'fa-file-image',
        'svg' => 'fa-file-image',
        'tiff' => 'fa-file-image',
        
        // Audio
        'mp3' => 'fa-file-audio',
        'wav' => 'fa-file-audio',
        'ogg' => 'fa-file-audio',
        'flac' => 'fa-file-audio',
        'aac' => 'fa-file-audio',
        
        // Video
        'mp4' => 'fa-file-video',
        'avi' => 'fa-file-video',
        'mov' => 'fa-file-video',
        'mkv' => 'fa-file-video',
        
        // Archives
        'zip' => 'fa-file-archive',
        'rar' => 'fa-file-archive',
        '7z' => 'fa-file-archive',
        'tar' => 'fa-file-archive',
        'gz' => 'fa-file-archive',
        
        // Code
        'html' => 'fa-file-code',
        'htm' => 'fa-file-code',
        'css' => 'fa-file-code',
        'js' => 'fa-file-code',
        'php' => 'fa-file-code',
        'py' => 'fa-file-code',
        'java' => 'fa-file-code',
        'json' => 'fa-file-code',
        
        // Executables
        'exe' => 'fa-file-code',
        'msi' => 'fa-file-code',
        'apk' => 'fa-file-code',
        
        // Default
        'default' => 'fa-file'
    ];

    return $iconClasses[$ext] ?? $iconClasses['default'];
}

function getFileColorClassPhp($fileName) {
    $ext = pathinfo($fileName, PATHINFO_EXTENSION);
    $ext = strtolower($ext);

    $colorClasses = [
        // Documents
        'pdf' => 'file-color-pdf',
        'doc' => 'file-color-doc',
        'docx' => 'file-color-doc',
        'xls' => 'file-color-xls',
        'xlsx' => 'file-color-xls',
        'ppt' => 'file-color-ppt',
        'pptx' => 'file-color-ppt',
        'txt' => 'file-color-txt',
        'rtf' => 'file-color-txt',
        'md' => 'file-color-txt',
        'csv' => 'file-color-csv',
        
        // Images
        'jpg' => 'file-color-image',
        'jpeg' => 'file-color-image',
        'png' => 'file-color-image',
        'gif' => 'file-color-image',
        'bmp' => 'file-color-image',
        'webp' => 'file-color-image',
        'svg' => 'file-color-image',
        'tiff' => 'file-color-image',
        
        // Audio
        'mp3' => 'file-color-audio',
        'wav' => 'file-color-audio',
        'ogg' => 'file-color-audio',
        'flac' => 'file-color-audio',
        'aac' => 'file-color-audio',
        
        // Video
        'mp4' => 'file-color-video',
        'avi' => 'file-color-video',
        'mov' => 'file-color-video',
        'mkv' => 'file-color-video',
        
        // Archives
        'zip' => 'file-color-archive',
        'rar' => 'file-color-archive',
        '7z' => 'file-color-archive',
        'tar' => 'file-color-archive',
        'gz' => 'file-color-archive',
        
        // Code
        'html' => 'file-color-code',
        'htm' => 'file-color-code',
        'css' => 'file-color-code',
        'js' => 'file-color-code',
        'php' => 'file-color-code',
        'py' => 'file-color-code',
        'java' => 'file-color-code',
        'json' => 'file-color-code',
        
        // Executables
        'exe' => 'file-color-exe',
        'msi' => 'file-color-exe',
        'apk' => 'file-color-exe',
        
        // Default
        'default' => 'file-color-default'
    ];

    return $colorClasses[$ext] ?? $colorClasses['default'];
}

// Fungsi untuk memformat ukuran byte menjadi format yang mudah dibaca (KB, MB, GB)
if (!function_exists('formatBytes')) {
    function formatBytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}


/**
 * Fungsi rekursif untuk mendapatkan path lengkap sebuah folder.
 * Digunakan untuk membangun path fisik folder di server.
 *
 * @param mysqli $conn Koneksi database.
 * @param int $folderId ID folder yang ingin dicari path-nya.
 * @return string Path folder relatif terhadap 'uploads/' (misal: 'folder_induk/subfolder').
 */
if (!function_exists('getFolderPath')) {
    function getFolderPath($conn, $folderId) {
        if ($folderId === NULL) {
            return ''; // Root folder
        }

        $path = [];
        $currentId = $folderId;

        while ($currentId !== NULL) {
            $stmt = $conn->prepare("SELECT folder_name, parent_id FROM folders WHERE id = ?");
            $stmt->bind_param("i", $currentId);
            $stmt->execute();
            $result = $stmt->get_result();
            $folder = $result->fetch_assoc();
            $stmt->close();

            if ($folder) {
                array_unshift($path, $folder['folder_name']);
                $currentId = $folder['parent_id'];
            } else {
                break; // Folder not found, stop
            }
        }
        return implode('/', $path);
    }
}

/**
 * Fungsi rekursif untuk menghapus folder fisik beserta isinya.
 *
 * @param string $dir Path direktori yang akan dihapus.
 * @return bool True jika berhasil dihapus, false jika gagal.
 */
if (!function_exists('deleteFolderRecursive')) {
    function deleteFolderRecursive($dir) {
        if (!is_dir($dir)) {
            return false;
        }
        $files = array_diff(scandir($dir), array('.', '..'));
        foreach ($files as $file) {
            $itemPath = "$dir/$file";
            (is_dir($itemPath)) ? deleteFolderRecursive($itemPath) : unlink($itemPath);
        }
        return rmdir($dir);
    }
}

/**
 * Fungsi rekursif untuk menghapus file dan subfolder dari database
 * yang berada di dalam folder tertentu.
 *
 * @param mysqli $conn Koneksi database.
 * @param int $folderId ID folder yang isinya akan dihapus dari DB.
 */
if (!function_exists('deleteFolderContentsFromDB')) {
    function deleteFolderContentsFromDB($conn, $folderId) {
        // Hapus file di dalam folder ini
        $stmt_files = $conn->prepare("DELETE FROM files WHERE folder_id = ?");
        if ($stmt_files) {
            $stmt_files->bind_param("i", $folderId);
            $stmt_files->execute();
            $stmt_files->close();
        } else {
            error_log("Error preparing delete files statement in deleteFolderContentsFromDB: " . $conn->error);
        }


        // Dapatkan subfolder
        $stmt_subfolders = $conn->prepare("SELECT id FROM folders WHERE parent_id = ?");
        if ($stmt_subfolders) {
            $stmt_subfolders->bind_param("i", $folderId);
            $stmt_subfolders->execute();
            $result_subfolders = $stmt_subfolders->get_result();
            while ($row = $result_subfolders->fetch_assoc()) {
                deleteFolderContentsFromDB($conn, $row['id']); // Rekursif
            }
            $stmt_subfolders->close();
        } else {
            error_log("Error preparing select subfolders statement in deleteFolderContentsFromDB: " . $conn->error);
        }
    }
}

/**
 * Fungsi untuk menghasilkan nama file unik jika sudah ada file dengan nama yang sama.
 *
 * @param string $originalName Nama file asli.
 * @param string $directory Direktori tempat file akan disimpan.
 * @return string Nama file unik.
 */
if (!function_exists('generateUniqueFileName')) {
    function generateUniqueFileName($originalName, $directory) {
        $info = pathinfo($originalName);
        $name = $info['filename'];
        $ext = isset($info['extension']) ? '.' . $info['extension'] : '';
        $counter = 1;
        $newName = $originalName;

        while (file_exists($directory . '/' . $newName)) {
            $newName = $name . '(' . $counter . ')' . $ext;
            $counter++;
        }
        return $newName;
    }
}

/**
 * Fungsi untuk menghasilkan nama folder unik jika sudah ada folder dengan nama yang sama.
 *
 * @param string $originalName Nama folder asli.
 * @param string $directory Direktori tempat folder akan disimpan.
 * @return string Nama folder unik.
 */
if (!function_exists('generateUniqueFolderName')) {
    function generateUniqueFolderName($originalName, $directory) {
        $counter = 1;
        $newName = $originalName;

        while (is_dir($directory . '/' . $newName)) {
            $newName = $originalName . '(' . $counter . ')';
            $counter++;
        }
        return $newName;
    }
}

/**
 * Menghitung ukuran total sebuah folder secara rekursif.
 *
 * @param string $dir Path ke folder yang akan dihitung ukurannya.
 * @return int Ukuran folder dalam byte.
 */
if (!function_exists('getFolderSize')) {
    function getFolderSize($dir) {
        $size = 0;
        if (!is_dir($dir)) {
            return $size;
        }

        // Menggunakan RecursiveIteratorIterator untuk menelusuri folder secara rekursif
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        return $size;
    }
}


// Pastikan fungsi logActivity hanya dideklarasikan sekali
if (!function_exists('logActivity')) {
    /**
     * Mencatat aktivitas pengguna ke tabel 'activities'.
     *
     * @param mysqli $conn Koneksi database.
     * @param int $userId ID pengguna yang melakukan aktivitas.
     * @param string $activityType Tipe aktivitas (e.g., 'upload_file', 'delete_file', 'rename_file', 'create_folder', 'download', 'login', 'share_link', 'archive').
     * @param string $description Deskripsi detail aktivitas.
     */
    function logActivity($conn, $userId, $activityType, $description) {
        // Pastikan koneksi dan user ID valid
        if (!$conn || !is_numeric($userId) || $userId <= 0) {
            error_log("Invalid parameters for logActivity: conn=" . ($conn ? "true" : "false") . ", userId=" . $userId);
            return;
        }

        $stmt = $conn->prepare("INSERT INTO activities (user_id, activity_type, description, timestamp) VALUES (?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("iss", $userId, $activityType, $description);
            if (!$stmt->execute()) {
                error_log("Error executing activity log statement: " . $stmt->error);
            }
            $stmt->close();
        } else {
            error_log("Error preparing activity log statement: " . $conn->error);
        }
    }
}

// NEW: Function to get time elapsed string
if (!function_exists('time_elapsed_string')) {
    function time_elapsed_string($datetime, $full = false) {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        $diff->w = floor($diff->d / 7);
        $diff->d -= $diff->w * 7;

        $string = array(
            'y' => 'year',
            'm' => 'month',
            'w' => 'week',
            'd' => 'day',
            'h' => 'hour',
            'i' => 'minute',
            's' => 'second',
        );
        foreach ($string as $k => &$v) {
            if ($diff->$k) {
                $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
            } else {
                unset($string[$k]);
            }
        }

        if (!$full) $string = array_slice($string, 0, 1);
        return $string ? implode(', ', $string) . ' ago' : 'just now';
    }
}

?>
