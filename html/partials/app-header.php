<?php
$pageTitle = $pageTitle ?? 'HomeServer';
$activeSection = $activeSection ?? '';
require_once __DIR__ . '/icons.php';
$navItems = [
  ['key' => 'home', 'label' => 'Home', 'href' => '/', 'icon' => 'home'],
  // Runtime areas are inserted here by app-shell.js from /php/system/runtime-config.php.
  ['key' => 'printer', 'label' => 'Printer', 'href' => '/printer/', 'icon' => 'printer'],
  ['key' => 'devices', 'label' => 'Devices', 'href' => '/devices/', 'icon' => 'devices', 'admin' => true],
  ['key' => 'system', 'label' => 'System', 'href' => '/system/', 'icon' => 'system', 'admin' => true],
  ['key' => 'activity', 'label' => 'Activity', 'href' => '/activity/', 'icon' => 'activity'],
];
?>
<header class="app-topbar">
  <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation">&#9776;</button>
  <div class="app-topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
  <div class="app-topbar-meta">
    <span class="app-weather" id="appWeather" aria-label="Outside weather">
      <span id="appWeatherIcon"></span>
      <span id="appOutsideTemp"></span>
    </span>
    <span id="appClock"></span>
  </div>
</header>

<aside class="app-sidebar" id="sidebarMenu">
  <div class="app-brand-row">
    <a class="app-brand" href="/">
      <span class="app-brand-mark"><?= app_icon('home') ?></span>
      <span data-site-label>HomeServer</span>
    </a>

    <div class="app-auth" id="appAuthPanel">
      <button class="app-auth-trigger" id="appAuthTrigger" type="button" aria-label="Admin login" aria-expanded="false" aria-controls="appAuthMenu" title="Admin login">
        <span class="app-auth-icon app-auth-icon-locked"><?= app_icon('lock') ?></span>
        <span class="app-auth-icon app-auth-icon-unlocked"><?= app_icon('unlock') ?></span>
        <span id="appAuthLabel">Admin login</span>
      </button>
    </div>
  </div>

  <nav class="app-nav" id="appNav">
    <?php foreach ($navItems as $item): ?>
      <?php
        $classes = [];
        if ($activeSection === $item['key']) { $classes[] = 'active'; }
        if (!empty($item['admin'])) { $classes[] = 'is-admin-hidden'; }
      ?>
      <a class="<?= htmlspecialchars(implode(' ', $classes)) ?>" href="<?= $item['href'] ?>" data-static-section="<?= htmlspecialchars($item['key']) ?>"<?= !empty($item['admin']) ? ' data-admin-nav="true" hidden' : '' ?>>
        <span class="app-nav-icon"><?= app_icon($item['icon']) ?></span>
        <span><?= $item['label'] ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="app-sidebar-footer app-system-card">
    <div class="app-system-title">
      <span class="status-dot"></span>
      <span>System healthy</span>
    </div>
    <dl>
      <div>
        <dt>Uptime</dt>
        <dd id="appSystemUptime">Loading…</dd>
      </div>
      <div>
        <dt>Last update</dt>
        <dd id="appSystemLastUpdate">Loading…</dd>
      </div>
      <div>
        <dt>Disk free</dt>
        <dd id="appSystemDisk">Loading…</dd>
      </div>
    </dl>
    <span id="appSystemVersion" class="app-system-version">v1.0.0</span>
  </div>
</aside>

<div class="app-auth-menu" id="appAuthMenu" hidden>
  <div class="app-auth-dialog" role="dialog" aria-modal="true" aria-labelledby="appAuthDialogTitle">
    <div class="app-auth-dialog-header">
      <div>
        <h2 id="appAuthDialogTitle">Admin access</h2>
        <p>Log in to unlock configuration changes for this browser session.</p>
      </div>
      <button id="appAuthClose" class="app-auth-close" type="button" aria-label="Close admin login">×</button>
    </div>
    <form id="appAuthLoginForm" class="app-auth-login-form">
      <label>
        <span>Username</span>
        <input id="appAuthUsername" type="text" autocomplete="username">
      </label>
      <label>
        <span>Password</span>
        <input id="appAuthPassword" type="password" autocomplete="current-password">
      </label>
      <button type="submit">Log in</button>
    </form>
    <div id="appAuthLoggedIn" class="app-auth-logged-in" hidden>
      <span id="appAuthProfile"></span>
      <a href="/system/">Open System</a>
      <button id="appAuthLogout" type="button">Log out</button>
    </div>
    <a id="appAuthSetupLink" href="/setup/" hidden>Start setup</a>
    <span id="appAuthStatus" role="status"></span>
  </div>
</div>
