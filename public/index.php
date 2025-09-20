<?php
declare(strict_types=1); // Enable strict types for safer PHP (e.g., no silent type juggling)

// ---- Session & Request Setup ----------------------------------------------

// Start the session so we can store/read CSRF token and one-time (flash) data
session_start();

// Send cache headers to prevent browsers from caching form responses
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// Create a CSRF token once per session (rotated on successful submit in handle.php)
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Small helper to safely escape any value before outputting into HTML
function h(string $v): string {
  return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

// ---- Read "flash" data set by handle.php (PRG pattern) --------------------

// One-time success message (string) shown after a successful POST->Redirect
$flashSuccess = $_SESSION['flash_success'] ?? null;
// One-time validation errors (array) populated when validation fails
$flashErrors  = $_SESSION['flash_errors']  ?? [];
// One-time "old" input (array) so we can repopulate fields after validation fails
$flashOld     = $_SESSION['flash_old']     ?? [];

// Flash data should be consumed exactly once, so clear it immediately
unset($_SESSION['flash_success'], $_SESSION['flash_errors'], $_SESSION['flash_old']);

// Initialize form fields using old input (or empty on first load / after success)
$name    = (string)($flashOld['name'] ?? '');
$email   = (string)($flashOld['email'] ?? '');
$message = (string)($flashOld['message'] ?? '');

// Path to storage dir (used only for the optional test log viewer below)
$dir = __DIR__ . '/../storage';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>PHP Form & Email Notification</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- External stylesheet for a clean, modern look -->
  <link href="/assets/styles.css" rel="stylesheet">
</head>
<body>
  <main class="container">
    <!-- Page heading -->
    <h1 class="page-title">PHP Form & Email Notification</h1>

    <!-- If a one-time success string exists, show it and then it's gone -->
    <?php if ($flashSuccess): ?>
      <div class="success"><?= h($flashSuccess) ?></div>
    <?php endif; ?>

    <!-- If there were validation errors, render them as a list -->
    <?php if ($flashErrors): ?>
      <div class="errors">
        <ul>
          <?php foreach ($flashErrors as $e): ?>
            <li><?= h($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- Card wrapper purely for visual style -->
    <section class="card">
      <!-- The form posts to handle.php which validates, saves, flashes, then redirects back -->
      <form id="contact-form" action="/handle.php" method="post" novalidate>
        <!-- CSRF token must be included and will be checked server-side -->
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

        <!-- Name field (repopulated from flash old input on validation failure) -->
        <label for="name">Name</label>
        <input id="name" type="text" name="name" placeholder="Name" value="<?= h($name) ?>">

        <!-- Email field -->
        <label for="email">Email</label>
        <input id="email" type="email" name="email" placeholder="Email" value="<?= h($email) ?>">

        <!-- Message field with a live character counter (updated by app.js) -->
        <label for="message">Message <span id="char-count">(<?= strlen($message) ?>/10 minimum)</span></label>
        <textarea id="message" name="message" placeholder="Message" rows="6"><?= h($message) ?></textarea>

        <!-- Buttons row -->
        <div class="actions">
          <button type="reset">Clear Form</button>
          <button type="submit">Submit</button>
        </div>
      </form>
    </section>

    <!-- Optional: simple dev-only log viewer (toggle by adding ?view_log=1 to URL) -->
    <?php if (isset($_GET['view_log']) && file_exists($dir . '/contact.log')): ?>
      <h2>Submitted Messages (for testing only)</h2>
      <p><a href="?">← Back to form</a></p>
      <?php
      // Read each JSON line from the log file and render a small entry card
      $lines = file($dir . '/contact.log', FILE_IGNORE_NEW_LINES);
      foreach ($lines as $line) {
        $data = json_decode($line, true);
        if ($data) {
          echo '<div class="log-entry">';
          echo '<strong>' . h($data['name']) . '</strong> (' . h($data['email']) . ')<br>';
          echo '<em>' . h($data['at']) . '</em><br>';
          echo '<p>' . nl2br(h($data['message'])) . '</p>';
          echo '</div>';
        }
      }
      ?>
    <?php else: ?>
      <!-- Handy link to toggle the log viewer on local/dev -->
      <p><a href="?view_log=1">View submitted messages (for testing)</a></p>
    <?php endif; ?>

    <!-- JS handles live message character count + a submit confirm dialog -->
    <script defer src="/assets/app.js"></script>
  </main>
</body>
</html>
