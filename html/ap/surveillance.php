<?php
require_once __DIR__ . '/../php/system/service.php';
$settings = get_system_settings($conn);
$surveillanceUrl = trim((string) ($settings['surveillance_url'] ?? ''));
if ($surveillanceUrl === '') {
  $surveillanceUrl = trim((string) ($settings['server_public_url'] ?? ''));
}
$surveillanceConfigured = $surveillanceUrl !== '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Apartment - Surveillance</title>
  <link rel="stylesheet" href="../style.css?v=20260530fix11" />
  <script src="../js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell">
<?php $pageTitle = "Surveillance"; ?>
<?php include 'header.php'; ?>

<main>
  <section class="dashboard">
    <div class="status-car">
      <h3>Surveillance</h3>
      <div class="status-cards">
        <div class="status-card">
          <h3>NVR / Home Assistant</h3>
          <?php if ($surveillanceConfigured): ?>
            <p><a href="<?= htmlspecialchars($surveillanceUrl) ?>" target="_blank" rel="noopener">Open surveillance</a></p>
          <?php else: ?>
            <p>Configure the surveillance URL in System settings.</p>
          <?php endif; ?>
        </div>
        <div class="status-card">
          <h3>Quick actions</h3>
          <button onclick="location.href='/ap/options.php'">Open options</button>
          <button onclick="location.href='/ap/'">Back to apartment</button>
        </div>
      </div>
    </div>
  </section>
</main>
</body>
</html>

