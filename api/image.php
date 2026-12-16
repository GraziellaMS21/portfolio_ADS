<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

$rawId = $_GET['id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId <= 0) {
    http_response_code(404);
    exit;
}

$imageId = (int) $rawId;
$allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

try {
    $db = getDatabaseConnection();
    $statement = $db->prepare('SELECT filename, mime_type, file_size, image_data FROM portfolio_images WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $imageId]);
    $row = $statement->fetch();

    if (!$row || !in_array((string) ($row['mime_type'] ?? ''), $allowedMimes, true)) {
        http_response_code(404);
        exit;
    }

    $data = $row['image_data'];
    if (is_resource($data)) {
        $data = stream_get_contents($data);
    }
    if (!is_string($data) || $data === '') {
        http_response_code(404);
        exit;
    }

    $etag = '"' . sha1($imageId . ':' . strlen($data) . ':' . ($row['filename'] ?? '')) . '"';
    header('Content-Type: ' . $row['mime_type']);
    header('Content-Length: ' . strlen($data));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=31536000, immutable');
    header('ETag: ' . $etag);

    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        exit;
    }

    echo $data;
} catch (Throwable $exception) {
    http_response_code(500);
    exit;
}
