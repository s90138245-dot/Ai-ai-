<?php
// feedback.php — ذخیره و خواندن نظرات در فایل JSON
header('Content-Type: application/json; charset=utf-8');

$file = __DIR__ . '/feedback.json';

// خواندن نظرات
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!file_exists($file)) { echo '[]'; exit; }
    echo file_get_contents($file);
    exit;
}

// ثبت نظر جدید
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $rating = isset($input['rating']) ? (int)$input['rating'] : 0;
    $text   = isset($input['text'])   ? trim((string)$input['text']) : '';

    if ($rating < 1 || $rating > 5) {
        http_response_code(400);
        echo json_encode(['error' => 'امتیاز باید بین ۱ تا ۵ باشد'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (mb_strlen($text) > 1000) {
        http_response_code(400);
        echo json_encode(['error' => 'متن خیلی بلند است'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $fp = fopen($file, 'c+');
    if (!$fp) { http_response_code(500); echo '{"error":"خطا در فایل"}'; exit; }
    flock($fp, LOCK_EX);

    $size = filesize($file);
    $content = $size > 0 ? fread($fp, $size) : '[]';
    $list = json_decode($content, true);
    if (!is_array($list)) $list = [];

    $list[] = [
        'rating'     => $rating,
        'text'       => $text,
        'created_at' => date('c')
    ];
    if (count($list) > 200) $list = array_slice($list, -200);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($list, JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'متد مجاز نیست']);
