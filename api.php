<?php
// فقط این سه خط را پر کن (هر سرویس سازگار با OpenAI)
$API_URL = getenv('API_URL') ?: '';   // آدرس کامل chat/completions
$API_KEY = getenv('API_KEY') ?: '';     // فقط در تنظیمات امن هاست
$MODEL   = getenv('MODEL') ?: '';
$LIMIT   = 10;   // سقف روزانه برای هر IP

header('Content-Type: application/json; charset=utf-8');
function out($code, $msg) { http_response_code($code); echo json_encode(['notes'=>$msg], JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, 'درخواست نامعتبر');
if (!$API_URL || !$API_KEY || !$MODEL) out(503, 'سرویس هوش مصنوعی هنوز تنظیم نشده است.');
$text = trim($_POST['text'] ?? '');
if ($text === '') out(400, 'فعلاً فقط متن پشتیبانی می‌شود. متن درس را بچسبانید.');
if (strlen($text) > 60000) out(413, 'متن خیلی بلند است. آن را در چند بخش بفرستید.');

$f = sys_get_temp_dir().'/kerasp_'.md5($_SERVER['REMOTE_ADDR'].date('Ymd'));
$n = (int)@file_get_contents($f);
if ($n >= $LIMIT) out(429, 'سقف امروز شما تمام شده است.');
file_put_contents($f, $n + 1, LOCK_EX);

$prompt = 'از متن درس زیر به فارسی سه بخش بساز: ۱) جزوه‌ی مرتب ۲) خلاصه ۳) سوالات احتمالی امتحان با پاسخ. فقط از خود متن استفاده کن و چیزی از خودت اضافه نکن.';
$ch = curl_init($API_URL);
curl_setopt_array($ch, [
  CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json', "Authorization: Bearer $API_KEY"],
  CURLOPT_POSTFIELDS => json_encode(['model'=>$MODEL, 'messages'=>[
    ['role'=>'system','content'=>$prompt], ['role'=>'user','content'=>$text]]]),
]);
$res = json_decode((string)curl_exec($ch), true);
$notes = $res['choices'][0]['message']['content'] ?? null;
if (!$notes) out(502, 'سرویس هوش مصنوعی پاسخ نداد.');
out(200, $notes);
