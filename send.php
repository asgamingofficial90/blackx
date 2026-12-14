
<?php
// No spaces or HTML before this PHP opening tag.
header('Content-Type: application/json; charset=utf-8');

function respond($success, $message, $status = 200) {
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Only POST requests are allowed.', 405);
}

// Read credentials from Render Environment Variables.
$botToken = getenv("9019569584:AAFHsmn49qPmvb_lLOExtMCzPZktt8yV52I");
$chatId   = getenv("6659955467");

if (!$botToken || !$chatId) {
    respond(false, 'Telegram credentials missing. Check Render Environment Variables.', 500);
}

// Check uploaded photo.
if (!isset($_FILES['photo'])) {
    respond(false, 'Photo file is missing.', 400);
}

$file = $_FILES['photo'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    respond(false, 'Photo upload failed. Error code: ' . $file['error'], 400);
}

if ($file['size'] > 5 * 1024 * 1024) {
    respond(false, 'Photo must be smaller than 5 MB.', 413);
}

$mime = mime_content_type($file['tmp_name']);

if ($mime !== 'image/jpeg' && $mime !== 'image/png') {
    respond(false, 'Only JPG and PNG images are accepted.', 415);
}

if (!function_exists('curl_init')) {
    respond(false, 'PHP cURL extension is not enabled.', 500);
}

// Send only a photo the user explicitly chose to capture and send.
$apiUrl = "https://api.telegram.org/bot{$botToken}/sendPhoto";

$postData = [
    'chat_id' => $chatId,
    'photo' => new CURLFile(
        $file['tmp_name'],
        $mime,
        $file['name']
    ),
    'caption' => 'Photo sent with the user’s consent.'
];

$ch = curl_init($apiUrl);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postData,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 60
]);

$result = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($result === false) {
    respond(false, 'Connection error: ' . $curlError, 502);
}

$telegram = json_decode($result, true);

if ($httpCode !== 200 || !isset($telegram['ok']) || $telegram['ok'] !== true) {
    $description = $telegram['description'] ?? 'Telegram API request failed.';
    respond(false, $description, 502);
}

respond(true, 'Photo sent successfully to Telegram.');
