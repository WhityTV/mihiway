<?php

require_once __DIR__ . '/../lan/lan.php';

class MediaUpload extends Lan {
    public function __construct() {
        parent::__construct();
    }
}

$media = new MediaUpload();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function mihiway_json_fail(string $message): void {
    echo json_encode(['ok' => false, 'error' => $message]);
    exit;
}

if (!isset($_SESSION['userId'])) {
    http_response_code(403);
    mihiway_json_fail('not logged in');
}

if (!isset($_SESSION['pending_media']) || !is_array($_SESSION['pending_media'])) {
    $_SESSION['pending_media'] = [];
}

$allowedImageTypes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];
$allowedVideoTypes = [
    'video/mp4' => 'mp4',
];
$maxImageSize = 10 * 1024 * 1024; // 10 MiB shown as 10 MB in the UI
$maxVideoSize = 20 * 1024 * 1024; // 20 MiB shown as 20 MB in the UI
$maxImageCount = 30;
$maxVideoCount = 3;

$tmpDir = __DIR__ . '/../../uploads/tmp/';

if (($_POST['action'] ?? 'upload') === 'delete') {
    $token = $_POST['token'] ?? '';
    if (isset($_SESSION['pending_media'][$token])) {
        $storedFile = $tmpDir . basename($_SESSION['pending_media'][$token]['file']);
        if (is_file($storedFile)) {
            unlink($storedFile);
        }
        unset($_SESSION['pending_media'][$token]);
    }
    echo json_encode(['ok' => true]);
    exit;
}

if (!isset($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) {
    mihiway_json_fail($media->getLan('upload_failed'));
}

$mimeType = mime_content_type($_FILES['media']['tmp_name']);
$fileSize = $_FILES['media']['size'];

if (isset($allowedImageTypes[$mimeType])) {
    $mediaType = 'image';
    $ext = $allowedImageTypes[$mimeType];
    if ($fileSize > $maxImageSize) {
        mihiway_json_fail($media->getLan('image_too_large'));
    }
} elseif (isset($allowedVideoTypes[$mimeType])) {
    $mediaType = 'video';
    $ext = $allowedVideoTypes[$mimeType];
    if ($fileSize > $maxVideoSize) {
        mihiway_json_fail($media->getLan('video_too_large'));
    }
} else {
    mihiway_json_fail($media->getLan('invalid_image'));
}

$imageCount = 0;
$videoCount = 0;
foreach ($_SESSION['pending_media'] as $pending) {
    if ($pending['media_type'] === 'video') {
        $videoCount++;
    } else {
        $imageCount++;
    }
}

if ($mediaType === 'image' && $imageCount >= $maxImageCount) {
    mihiway_json_fail($media->getLan('too_many_images'));
}

if ($mediaType === 'video' && $videoCount >= $maxVideoCount) {
    mihiway_json_fail($media->getLan('too_many_videos'));
}

$token = bin2hex(random_bytes(16));
$storedName = $token . '.' . $ext;

if (!move_uploaded_file($_FILES['media']['tmp_name'], $tmpDir . $storedName)) {
    mihiway_json_fail($media->getLan('upload_failed'));
}

$_SESSION['pending_media'][$token] = [
    'file' => $storedName,
    'ext' => $ext,
    'media_type' => $mediaType,
];

echo json_encode([
    'ok' => true,
    'token' => $token,
    'media_type' => $mediaType,
    'file' => $storedName,
]);
