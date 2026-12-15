<?php
/**
 * Authorized Private File Stream Controller
 * Manga Automobiles
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_helper.php';
require_once __DIR__ . '/includes/rbac_helper.php';

require_login();
$user = get_logged_in_user();

$type = sanitize_input($_GET['type'] ?? '');
$id = intval($_GET['id'] ?? 0);

if (empty($type) || $id <= 0) {
    http_response_code(400);
    die("Invalid file request parameters.");
}

$filepath = null;
$filename = 'document';
$mime_type = 'application/octet-stream';

try {
    if ($type === 'resume') {
        // Must possess applications.view permission to download candidate resumes
        if (!has_permission('applications.view')) {
            set_flash_message('danger', 'Access Denied: You do not have permission to access private job application resumes.');
            redirect('/MangaAutos/auth/dashboard.php');
        }

        $stmt = $pdo->prepare("SELECT resume_path, name FROM applications WHERE id = ?");
        $stmt->execute([$id]);
        $app = $stmt->fetch();

        if (!$app || empty($app['resume_path'])) {
            http_response_code(404);
            die("Application document not found.");
        }

        $raw_filename = basename($app['resume_path']);
        $filepath = __DIR__ . '/storage/uploads/private/' . $raw_filename;
        if (!file_exists($filepath)) {
            // Check legacy uploads path fallback
            $filepath = __DIR__ . '/' . $app['resume_path'];
        }

        $filename = 'Resume_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $app['name']) . '.' . pathinfo($raw_filename, PATHINFO_EXTENSION);
    } else {
        http_response_code(400);
        die("Unsupported file type requested.");
    }

    if (!file_exists($filepath) || !is_file($filepath)) {
        http_response_code(404);
        die("Requested document file does not exist on disk.");
    }

    // Determine MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $filepath);
    finfo_close($finfo);

    // Audit Log File Access
    $log = $pdo->prepare("INSERT INTO audit_logs (username, action, ip_address) VALUES (?, ?, ?)");
    $log->execute([$user['email'], "Downloaded Private Document ID: {$id} Type: {$type}", $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);

    // Clear output buffer and stream file headers
    if (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mime_type);
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    exit;

} catch (Exception $e) {
    error_log("Private Download Error: " . $e->getMessage());
    http_response_code(500);
    die("Server error streaming private file.");
}

