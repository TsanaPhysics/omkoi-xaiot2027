<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/training/bootstrap.php';

$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid material ID.';
    exit;
}

$pdo = tr_pdo();
if (!$pdo) {
    http_response_code(503);
    echo 'Database unavailable.';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM tr_materials WHERE id = ? AND is_published = 1 LIMIT 1');
$stmt->execute([$id]);
$mat = $stmt->fetch();
if (!$mat) {
    http_response_code(404);
    echo 'Material not found.';
    exit;
}

$relPath = ltrim(str_replace('\\', '/', (string) $mat['file_path']), '/');
if (str_contains($relPath, '..')) {
    http_response_code(403);
    echo 'Forbidden path.';
    exit;
}

$projectRoot = realpath(__DIR__ . '/..');
$fullPath = realpath($projectRoot . '/' . $relPath);
if ($fullPath === false || !str_starts_with($fullPath, $projectRoot . DIRECTORY_SEPARATOR) || !is_file($fullPath)) {
    http_response_code(404);
    echo 'File not found on server.';
    exit;
}

$pdo->prepare('UPDATE tr_materials SET download_count = download_count + 1 WHERE id = ?')->execute([$id]);

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeMap = [
    'pdf' => 'application/pdf',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'zip' => 'application/zip',
    'ino' => 'text/plain; charset=utf-8',
];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';
$filename = basename($fullPath);

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
$disposition = ($ext === 'pdf') ? 'inline' : 'attachment';
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($filename) . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
readfile($fullPath);
exit;
