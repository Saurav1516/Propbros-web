<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
session_start();

/* ================= CONFIG ================= */

$to = 'saurav.adlogues@gmail.com';
$from_fixed = 'info@propbros.in'; // MUST exist on server
$log_file = __DIR__ . '/form_submissions.log';

$min_time_seconds = 3;
$max_time_seconds = 3600;
$min_interval_seconds = 8;
$max_per_hour_from_ip = 60;

define('RECAPTCHA_SECRET_KEY', '6LelGQQsAAAAADii4txWtB3lu1VYeVqisS9gsDZu');

/* ================= HELPERS ================= */

function clean_text($s) {
    $s = trim((string)$s);
    $s = strip_tags($s);
    return str_replace(["\r","\n","%0a","%0d"], '', $s);
}

function sanitize_email_for_header($email) {
    $e = filter_var((string)$email, FILTER_SANITIZE_EMAIL);
    return str_replace(["\r","\n","%0a","%0d"], '', $e);
}

function log_line($path, $line) {
    @file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function submissions_from_ip_last_hour($path, $ip) {
    if (!file_exists($path)) return 0;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $cutoff = time() - 3600;
    $count = 0;

    foreach (array_reverse($lines) as $ln) {
        if (preg_match('/^\[(\d+)\]\|([^\|]+)/', $ln, $m)) {
            if ((int)$m[1] < $cutoff) break;
            if ($m[2] === $ip) $count++;
        }
    }
    return $count;
}

/* ================= REQUEST ================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$now = time();
$ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

/* ================= ANTI-SPAM ================= */

// Honeypot
if (!empty($_POST['website'])) {
    log_line($log_file, "[$now]|$ip|HONEYPOT|blocked");
    exit('Spam detected');
}

// Session throttle
if (isset($_SESSION['last_submit']) && ($now - $_SESSION['last_submit']) < $min_interval_seconds) {
    exit('Please wait before submitting again.');
}
$_SESSION['last_submit'] = $now;

// IP throttle
if (submissions_from_ip_last_hour($log_file, $ip) >= $max_per_hour_from_ip) {
    log_line($log_file, "[$now]|$ip|RATE_LIMIT|blocked");
    exit('Too many requests');
}

/* ================= FORM DATA ================= */

$firstname   = clean_text($_POST['firstname'] ?? '');
$lastname    = clean_text($_POST['lastname'] ?? '');
$name        = trim("$firstname $lastname");
$email       = sanitize_email_for_header($_POST['email'] ?? '');
$phone       = clean_text($_POST['phone'] ?? '');
$enquiryType = clean_text($_POST['enquiryType'] ?? '');
$message     = trim(strip_tags($_POST['message'] ?? ''));
$form_time   = (int)($_POST['form_time'] ?? 0);
$captcha     = $_POST['g-recaptcha-response'] ?? '';

/* ================= VALIDATION ================= */

if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match('/^[0-9]{7,15}$/', $phone) ||
    strlen($name) < 2 || strlen($message) < 3) {
    header('Location: error.html'); exit();
}

if ($form_time <= 0 || ($now - $form_time) < $min_time_seconds || ($now - $form_time) > $max_time_seconds) {
    header('Location: error.html'); exit();
}

/* ================= CAPTCHA ================= */

$verify = file_get_contents(
    'https://www.google.com/recaptcha/api/siteverify',
    false,
    stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query([
                'secret'   => RECAPTCHA_SECRET_KEY,
                'response' => $captcha,
                'remoteip' => $ip
            ])
        ]
    ])
);

$response = json_decode($verify);
if (empty($response->success)) {
    header('Location: error.html'); exit();
}

/* ================= EMAIL ================= */

$subject = "Website Contact: " . substr($name, 0, 80);

$body =
"New contact form submission:\n\n" .
"Name: $name\n" .
"Email: $email\n" .
"Phone: $phone\n" .
"Enquiry: $enquiryType\n\n" .
"Message:\n$message\n\n" .
"IP: $ip\n" .
"Date: " . date('Y-m-d H:i:s');

$headers  = "From: PropBros <{$from_fixed}>\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

/* IMPORTANT: -f FLAG */
$sent = mail($to, $subject, $body, $headers, "-f{$from_fixed}");

if ($sent) {
    log_line($log_file, "[$now]|$ip|$email|SENT|ok");
    header('Location: thankyou.html');
} else {
    log_line($log_file, "[$now]|$ip|$email|SEND_FAIL");
    header('Location: error.html');
}
exit();
