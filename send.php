
<?php

header('Content-Type: application/json; charset=utf-8');

function respond($success, $message, $code = 200) {
    http_response_code($code);

    echo json_encode([
        'success' => $success,
        'error' => $success ? null : $message,
        'message' => $success ? $message : null
    ]);

    exit;
}

// CHANGE THESE TWO VALUES
$BOT_TOKEN = 'YOUR_NEW_BOT_TOKEN';
$CHAT_ID = 'YOUR_TELEGRAM_CHAT_ID';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'POST request required', 405);
}

if (
    $BOT_TOKEN === '9019569584:AAFHsmn49qPmvb_lLOExtMCzPZktt8yV52I' ||
    $CHAT_ID === '6659955467'
) {
    respond(false, 'Telegram credentials not configured', 500);
}

if (!isset($_FILES['photo'])) {
    respond(false, 'Photo not received', 400);
}

$file = $_FILES['photo'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    respond(false, 'Upload error: '.$file['error'], 400);
}

if ($file['size'] > 5 * 1024 * 1024) {
    respond(false, 'Photo maximum size is 5MB', 413);
}

if (!function_exists('curl_init') ||
    !function_exists('finfo_open')) {
    respond(false, 'PHP cURL and Fileinfo required', 500);
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if ($mime !== 'image/jpeg') {
    respond(false, 'JPEG image required', 400);
}

$url = "https://api.telegram.org/bot".$BOT_TOKEN."/sendPhoto";

$post = [
    'chat_id' => $CHAT_ID,
    'photo' => new CURLFile(
        $file['tmp_name'],
        'image/jpeg',
        'blackx-photo.jpg'
    ),
    'caption' => 'BLACK X - User-approved photo'
];

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $post,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 45
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($response === false) {
    respond(false, 'Telegram connection error: '.$error, 502);
}

$data = json_decode($response, true);

if ($httpCode !== 200 ||
    !is_array($data) ||
    empty($data['ok'])) {

    $message = is_array($data)
        ? ($data['description'] ?? 'Telegram API error')
        : 'Invalid Telegram response';

    respond(false, $message, 502);
}

respond(true, 'Photo sent successfully!');
