<?php
declare(strict_types=1);

session_start(); // Required to access $_SESSION (CSRF token + flash data)

// Autoload Composer dependencies
require __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use Dotenv\Dotenv; // <-- add phpdotenv

// ---- Load .env file ---------------------------------------------------------

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad(); // loads .env but won’t throw error if missing

// ---- Request Guard ----------------------------------------------------------

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /');
  exit;
}

// ---- Read & Normalize Inputs ------------------------------------------------

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');
$csrf    = trim($_POST['csrf'] ?? '');

$errors = [];

// ---- CSRF Validation --------------------------------------------------------

if (!hash_equals($_SESSION['csrf'] ?? '', $csrf)) {
  $errors[] = 'Invalid form token. Please refresh and try again.';
}

// ---- Validation -------------------------------------------------------------

if (mb_strlen($name) < 2) {
  $errors[] = 'Name must be at least 2 characters long';
} elseif (mb_strlen($name) > 50) {
  $errors[] = 'Name must be less than 50 characters';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $errors[] = 'Email is not valid';
} elseif (mb_strlen($email) > 255) {
  $errors[] = 'Email must be less than 255 characters';
}

if (mb_strlen($message) < 10) {
  $errors[] = 'Message must be at least 10 characters long';
} elseif (mb_strlen($message) > 1000) {
  $errors[] = 'Message must be less than 1000 characters';
}

if ($errors) {
  $_SESSION['flash_errors'] = $errors;
  $_SESSION['flash_old']    = ['name'=>$name,'email'=>$email,'message'=>$message];
  header('Location: /');
  exit;
}

// ---- Persistence: Save JSON log --------------------------------------------

$dir = __DIR__ . '/../storage';
if (!is_dir($dir)) {
  mkdir($dir, 0700, true);
}

$payload = json_encode(
  ['name'=>$name,'email'=>$email,'message'=>$message,'at'=>date('c')],
  JSON_UNESCAPED_UNICODE
);

if ($payload === false) {
  $_SESSION['flash_errors'] = ['Failed to encode message.'];
  $_SESSION['flash_old']    = ['name'=>$name,'email'=>$email,'message'=>$message];
  header('Location: /');
  exit;
}

$ok = file_put_contents($dir . '/contact.log', $payload . PHP_EOL, FILE_APPEND | LOCK_EX);

if ($ok === false) {
  $_SESSION['flash_errors'] = ['Failed to save message. Check folder permissions.'];
  $_SESSION['flash_old']    = ['name'=>$name,'email'=>$email,'message'=>$message];
  header('Location: /');
  exit;
}

// ---- Email Notification -----------------------------------------------------

$dsn        = $_ENV['MAILER_DSN'] ?? '';
$to         = $_ENV['TO_EMAIL'] ?? '';
$from       = $_ENV['FROM_EMAIL'] ?? $to;

if ($dsn === '' || $to === '') {
  $_SESSION['flash_errors'] = ['Email configuration is missing. Please set MAILER_DSN and TO_EMAIL in your .env file.'];
  $_SESSION['flash_old']    = ['name'=>$name,'email'=>$email,'message'=>$message];
  header('Location: /');
  exit;
}

$cleanName  = str_replace(["\r", "\n"], ' ', $name);
$cleanEmail = str_replace(["\r", "\n"], ' ', $email);

$subject = 'New Contact Form Submission from ' . mb_substr($cleanName, 0, 80);

$emailMsg = (new Email())
    ->from(new Address($from, 'Website Contact'))
    ->to(new Address($to, 'Site Owner'))
    ->replyTo(new Address($cleanEmail, $cleanName))
    ->subject($subject)
    ->text("From: {$cleanName} <{$cleanEmail}>\n\n{$message}")
    ->html(
        '<p><strong>Name:</strong> ' . htmlspecialchars($cleanName, ENT_QUOTES, 'UTF-8') . '</p>' .
        '<p><strong>Email:</strong> ' . htmlspecialchars($cleanEmail, ENT_QUOTES, 'UTF-8') . '</p>' .
        '<p><strong>Message:</strong><br>' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '</p>'
    );

try {
  $transport = Transport::fromDsn($dsn);
  $mailer    = new Mailer($transport);
  $mailer->send($emailMsg);
} catch (Throwable $e) {
  $_SESSION['flash_errors'] = ['We could not send the email right now. Please try again shortly.'];
  $_SESSION['flash_old']    = ['name'=>$name,'email'=>$email,'message'=>$message];
  header('Location: /');
  exit;
}

// ---- Final Success ----------------------------------------------------------

$_SESSION['flash_success'] = "Thank you, {$name}! Your message has been saved successfully.";
$_SESSION['csrf']          = bin2hex(random_bytes(16));

header('Location: /');
exit;
