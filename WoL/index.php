<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   STATUS PAGE  "Device state"  (public version "WoL").
   Protected by the PHP login (php-auth.php).
   The whole UI is translated into the browser's language (see scripts/autotranslate/i18n.php).
   ============================================================================ */

/* Access guard FIRST: enforces the "local only" setting (settings page,
   "Access" tab) on every request, also under Apache. */
require __DIR__ . '/scripts/access-guard.php';

require __DIR__ . '/scripts/php-auth.php';
php_auth_guard();
require __DIR__ . '/scripts/autotranslate/i18n.php';
require __DIR__ . '/scripts/lib.php';

/* ------------------------------------------------------------------ */
/*  Schedule tab: session token + one-time flash message               */
/* ------------------------------------------------------------------ */

if (empty($_SESSION['wol_csrf'])) {
    $_SESSION['wol_csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['wol_csrf'];

function wol_redirect($tab) {
    header('Location: index.php?tab=' . ($tab === 'schedules' ? 'schedules' : 'devices'));
    exit;
}

function wol_flash($type, $message) {
    $_SESSION['wol_flash'] = array('type' => $type, 'message' => $message);
}

function wol_take_flash() {
    if (empty($_SESSION['wol_flash'])) { return null; }
    $flash = $_SESSION['wol_flash'];
    unset($_SESSION['wol_flash']);
    return $flash;
}

function wol_wobble($s) {
    /* Same scrambling as scripts/devices.php: device names must not be
       readable by translation tools. The browser decodes them again. */
    $out = '';
    $len = strlen($s);
    for ($i = 0; $i < $len; $i++) {
        $out .= chr(ord($s[$i]) ^ (($i % 5) + 7));
    }
    return base64_encode($out);
}

function wol_next_label($timestamp) {
    if ($timestamp === null) { return t('sched.disabled'); }
    $today    = date('Y-m-d');
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $day      = date('Y-m-d', $timestamp);
    if ($day === $today) {
        return t('sched.today') . ' ' . date('H:i', $timestamp);
    }
    if ($day === $tomorrow) {
        return t('sched.tomorrow') . ' ' . date('H:i', $timestamp);
    }
    return date('Y-m-d H:i', $timestamp);
}

function wol_day_list($days) {
    $names = array();
    foreach ($days as $day) {
        $names[] = t('day.' . (int)$day);
    }
    return implode(', ', $names);
}

function wol_schedule_title($item) {
    if ($item['type'] === 'weekly') {
        if (count($item['days']) === 7) {
            return t('sched.everyday') . ' ' . t('sched.at') . ' ' . $item['time'];
        }
        return t('sched.every') . ' ' . wol_day_list($item['days'])
             . ' ' . t('sched.at') . ' ' . $item['time'];
    }
    return t('sched.once_on') . ' ' . $item['date'] . ' ' . t('sched.at') . ' ' . $item['time'];
}

function wol_sort_schedules($items) {
    usort($items, function ($a, $b) {
        $na = wl_next_run($a);
        $nb = wl_next_run($b);
        if ($na === null && $nb === null) { return 0; }
        if ($na === null) { return 1; }
        if ($nb === null) { return -1; }
        return $na <=> $nb;
    });
    return $items;
}

$tab = isset($_GET['tab']) && $_GET['tab'] === 'schedules' ? 'schedules' : 'devices';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedAction = isset($_POST['action']) ? (string)$_POST['action'] : '';

    if (!isset($_POST['csrf']) || !hash_equals($csrf, (string)$_POST['csrf'])) {
        wol_flash('error', t('err.csrf'));
        wol_redirect('schedules');
    }

    if ($postedAction === 'add') {
        $deviceId = isset($_POST['device_id']) ? (int)$_POST['device_id'] : 0;
        $type = isset($_POST['type']) ? (string)$_POST['type'] : 'once';
        $date = isset($_POST['date']) ? (string)$_POST['date'] : '';
        $time = isset($_POST['time']) ? (string)$_POST['time'] : '';
        $days = isset($_POST['days']) && is_array($_POST['days']) ? $_POST['days'] : array();

        $devices = wl_load_devices();
        $wolDevices = wl_wol_devices($devices);
        if (!isset($wolDevices[$deviceId])) {
            wol_flash('error', t('err.invalid.device'));
            wol_redirect('schedules');
        }

        $result = wl_add_schedule($deviceId, $type, $date, $time, $days);
        /* Success returns the new ID ("wol_..."); errors return
           "invalid.*". */
        if (is_string($result) && strpos($result, 'invalid.') === 0) {
            wol_flash('error', t('err.' . $result));
        } else {
            wol_flash('ok', t('msg.added'));
        }
        wol_redirect('schedules');
    }

    if ($postedAction === 'delete') {
        $id = isset($_POST['id']) ? (string)$_POST['id'] : '';
        $ok = wl_delete_schedule($id);
        wol_flash($ok ? 'ok' : 'error', $ok ? t('msg.deleted') : t('err.notfound'));
        wol_redirect('schedules');
    }

    if ($postedAction === 'toggle') {
        $id = isset($_POST['id']) ? (string)$_POST['id'] : '';
        $ok = wl_toggle_schedule($id);
        wol_flash($ok ? 'ok' : 'error', $ok ? t('msg.toggled') : t('err.notfound'));
        wol_redirect('schedules');
    }

    wol_flash('error', t('err.action'));
    wol_redirect('schedules');
}

$flash = wol_take_flash();
$devices = wl_load_devices();
$wolDevices = wl_wol_devices($devices);
$schedules = wol_sort_schedules(wl_load_schedules());
$schedulerAlive = wl_scheduler_alive();
$today = date('Y-m-d');
$defaultDate = date('Y-m-d', strtotime('+1 day'));
$timezone = date_default_timezone_get();

/* The texts that the JavaScript part of the page needs, in the current
   language (English is the automatic fallback if a translation fails). */
$js_i18n = array(
    'statusOffline' => t('status.offline'),
    'statusWaiting' => t('status.waiting'),
    'statusPinged'  => t('status.pinged'),
    'statusOnline'  => t('status.online'),
    'statusRedirected' => t('status.redirected'),
    'bigStart'      => t('big.start'),
    'bigChecking'   => t('big.checking'),
    'bigWaiting'    => t('big.waiting'),
    'bigRunning'    => t('big.running'),
    'bigRedirected' => t('big.redirected'),
    'cardStart'     => t('card.start'),
    'cardRunning'   => t('card.running'),
    'shutdownBtn'   => t('shutdown.btn'),
    'modalTitle'    => t('modal.shutdown.title'),
    'modalMsg'      => t('modal.shutdown.msg'),
    'modalRebootMsg'=> t('modal.reboot.msg'),
    'rebootAria'    => t('reboot.btn'),
    'btnYes'        => t('btn.yes'),
    'btnCancel'     => t('btn.cancel'),
    'deviceFallback'=> t('device.fallback'),
);
?>
<!DOCTYPE html>
<html lang="<?php echo i18n_html_lang(); ?>">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>WoL</title>

  <!-- Applies the saved color scheme BEFORE the page is drawn (prevents a quick
       flash of the wrong color). Without a saved choice the browser default applies; the fallback stays "dark". -->
  <script type="text/javascript">
    (function(){
      var theme = localStorage.getItem('theme');
      if (!theme) {
        theme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) ? 'light' : 'dark';
      }
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>

  <!-- Favicon stuff -->
  <!-- Website favicon, also used for ".lnk" web links (16x16 pixels, icon format). -->
  <link rel="shortcut icon" href="../systemdata/images/Favicon/favicon.ico">
  <!-- Another favicon (32x32 pixels, PNG format). -->
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon.png" sizes="32x32">
  <!-- Larger favicon. -->
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon128.png" sizes="128x128">
  <!-- Even larger favicon. -->
  <link rel="icon" type="image/png" href="../systemdata/images/Favicon/favicon192.png" sizes="192x192">
  <!-- Icon for Apple devices, WhatsApp links, Instagram links, etc. -->
  <link rel="apple-touch-icon" sizes="180x180" href="../systemdata/images/Favicon/apple-touch-icon.png">
  <!-- Tile color (background) in the Windows menu when the page is linked there. -->
  <meta name="msapplication-TileColor" content="#000000">
  <!-- Icon for linking the page in the Windows start menu (tile icon). -->
  <meta name="msapplication-TileImage" content="../systemdata/images/Favicon/mstile-144x144.png">
  <!-- More Windows tile stuff. -->
  <meta name="msapplication-square150x150logo" content="../systemdata/images/Favicon/mstile-150x150.png">
  <!-- Color browsers pick for the search bar etc. when they support it (preferred for mobile). -->
  <meta name="theme-color" content="#000000">
  <!-- Same as above, but specifically for Internet Explorer on Windows Phones. -->
  <meta name="msapplication-navbutton-color" content="#000000">
  <!-- Allows mobile browsers (e.g. Chrome) to add the app to the home screen. -->
  <meta name="mobile-web-app-capable" content="yes">

  <!-- CSS stuff -->
  <!-- This ONE file loads the complete page style. -->
  <link rel="stylesheet" href="../systemdata/css/base.layout.css?v=23" type="text/css" media="all" />

</head>
<body class="no-js tmpl-index html-default layout-1col_3 lang-en page-status">

  <script type="text/javascript">document.body.className=(document.body.className.replace(/(\s|^)no-js(\s|$)/, '$1$2') + ' js').replace(/^\s+|\s+$/g, "");</script>
    <a id="top" class="skiplink-anchor"></a>

    <noscript class="jswarn-global jsremove">
      <div>
        <strong><?php echo t('noscript.1'); ?></strong><br /><?php echo t('noscript.2'); ?>
      </div>
    </noscript>

  <div class="ym-column">
  <div class="ym-col3" role="main">
  <div class="ym-cbox ym-clearfix">
  <div class="ym-contain-fl">
    <a id="content" name="content" class="skiplink-anchor"></a>

  <!-- Header: centered title, theme toggle on the right. -->
  <header class="page-header status-header">
    <?php if (!php_auth_bypass()): ?>
    <a href="scripts/logout.php" class="logout-btn" title="<?php echo t('header.logout'); ?>">&larr; <?php echo t('header.logout'); ?></a>
    <?php endif; ?>
    <h1 class="page-title status-title"><?php echo t('page.status.title'); ?></h1>
    <div class="header-actions">
      <?php if (php_auth_can_settings()) { ?>
      <a href="settings/index.php" class="theme-toggle settings-btn" aria-label="<?php echo t('header.settings.title'); ?>" title="<?php echo t('header.settings.title'); ?>">
        <img class="theme-icon" src="../systemdata/images/Buttons_etc/gear.svg" alt="" />
      </a>
      <?php } ?>
      <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php echo t('header.theme'); ?>">
        <img class="theme-icon theme-moon" src="../systemdata/images/Buttons_etc/moon.svg" alt="" />
        <img class="theme-icon theme-sun"  src="../systemdata/images/Buttons_etc/sun.svg"  alt="" />
      </button>
    </div>
  </header>

  <div class="item-page status-page">

    <div class="wol-tabs">
      <button type="button" class="wol-tab js-wol-tab <?php echo $tab === 'devices' ? 'is-active' : ''; ?>" data-wol-tab="devices"><?php echo t('tab.devices'); ?></button>
      <button type="button" class="wol-tab js-wol-tab <?php echo $tab === 'schedules' ? 'is-active' : ''; ?>" data-wol-tab="schedules"><?php echo t('tab.schedules'); ?></button>
    </div>

    <div class="wol-panel <?php echo $tab === 'devices' ? 'is-active' : ''; ?>" id="panel-devices">

    <!-- Status as text (default color). The small colored button next to it
         is disabled for now (invisible, like the dots in the cards) — the
         rule is commented out in custom.css and can be re-activated. -->
    <div class="status-row">
      <p id="status-line" class="status-line"><?php echo t('status.offline'); ?></p>
      <span id="status-btn" class="status-btn st-offline" aria-hidden="true"></span>
    </div>

    <!-- Large status circle. The state determines the color, the ring and the text.
         The whole circle is the start button — a click wakes the device.
         online  = green,  solid ring,              text "running"
         offline = red,    pulsing ring,            text "start device"
         waiting = orange, spinning ring with gaps, text "checking status"
         pinged  = yellow, spinning ring with gaps, text "waiting" -->
    <!-- The big circle lives in a wrapper so the shutdown button can sit
         NEXT TO the circle (never on top of it). -->
    <div class="circle-wrap" id="circle-wrap">
      <div id="big-circle" class="big-circle st-offline" role="button" aria-label="<?php echo t('circle.aria'); ?>" title="<?php echo t('circle.tooltip'); ?>">
        <div id="big-ring" class="big-ring st-offline"></div>
        <div id="big-core" class="big-core st-offline"><span id="big-text"><?php echo t('big.start'); ?></span></div>
      </div>
      <!-- The action buttons of the single-device layout (shutdown + reboot)
           hang together in one column so they always stay directly above /
           below each other. Both are shown by the script ONLY while the
           device is online AND the respective function is configured. If a
           button is not shown, the recess stays (visibility:hidden), so the
           button above it keeps its position – just as if it were there. -->
      <div class="circle-actions" id="circle-actions">
        <!-- The two square action buttons sit side by side: REBOOT
             (reload.svg, amber) LEFT, SHUTDOWN (power.svg, red) RIGHT.
             Both fill on hover/click and turn their SVG white. The script
             shows them only while the device is online AND the respective
             function is configured; otherwise the recess stays
             (visibility:hidden). After a CONFIRMED reboot the reboot button
             shows the hover design and its SVG rotates counterclockwise
             until the device is fully online again; after a CONFIRMED
             shutdown the shutdown button blinks until the device is
             offline. On phones the row moves below the circle. -->
        <button type="button" id="reboot-btn" class="reboot-btn" title="<?php echo t('reboot.btn'); ?>" aria-label="<?php echo t('reboot.btn'); ?>">
          <img src="../systemdata/images/Buttons_etc/reload.svg" alt="" />
        </button>
        <button type="button" id="shutdown-btn" class="shutdown-btn" title="<?php echo t('shutdown.btn'); ?>" aria-label="<?php echo t('shutdown.btn'); ?>">
          <img src="../systemdata/images/Buttons_etc/power.svg" alt="" />
        </button>
      </div>
    </div>

    <!-- Device list. Is built by the script below ONLY when several devices
         are set in device_config.php. With a single device it stays empty
         and the big circle above is used instead. -->
    <div id="device-list" class="device-list"></div>

    </div><!-- /panel-devices -->

    <div class="wol-panel <?php echo $tab === 'schedules' ? 'is-active' : ''; ?>" id="panel-schedules">

      <div class="sched-statusbar">
        <span class="sched-status <?php echo $schedulerAlive ? 'is-ok' : 'is-error'; ?>">
          <span class="sched-dot"></span>
          <?php echo $schedulerAlive ? t('sched.status.running') : t('sched.status.stopped'); ?>
        </span>
        <span class="sched-time">
          <?php echo t('sched.server_time', array('%time%' => date('H:i'), '%tz%' => $timezone)); ?>
        </span>
      </div>

      <?php if ($flash !== null) { ?>
        <div class="notice <?php echo $flash['type'] === 'ok' ? 'ok' : 'error'; ?>">
          <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
      <?php } ?>

      <?php if (!$schedulerAlive) { ?>
        <div class="notice error"><?php echo t('sched.warn.stopped'); ?></div>
      <?php } ?>

      <?php if (count($wolDevices) === 0) { ?>
        <p class="sched-empty"><?php echo t('sched.no.devices'); ?></p>
      <?php } else { ?>
      <form method="post" action="index.php?tab=schedules" class="sched-form wol-form">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
        <input type="hidden" name="action" value="add" />

        <div class="sched-form-head">
          <span class="sched-form-title"><?php echo t('sched.add'); ?></span>
        </div>

        <div class="sched-form-grid">
          <div class="field">
            <label for="wol-device"><?php echo t('sched.device'); ?></label>
            <select id="wol-device" name="device_id" required>
              <?php foreach ($wolDevices as $deviceId => $device) {
                  $name = isset($device['name']) && $device['name'] !== '' ? $device['name'] : t('device.fallback', array('%n%' => $deviceId));
              ?>
              <option value="<?php echo (int)$deviceId; ?>" data-wol-name="<?php echo htmlspecialchars(wol_wobble($name), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(t('device.fallback', array('%n%' => $deviceId)), ENT_QUOTES, 'UTF-8'); ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="field">
            <label><?php echo t('sched.type'); ?></label>
            <label class="sched-radio">
              <input type="radio" name="type" value="once" checked />
              <?php echo t('sched.once'); ?>
            </label>
            <label class="sched-radio">
              <input type="radio" name="type" value="weekly" />
              <?php echo t('sched.weekly'); ?>
            </label>
          </div>

          <div class="field js-wol-once">
            <label for="wol-date"><?php echo t('sched.date'); ?></label>
            <input type="date" id="wol-date" name="date" value="<?php echo $defaultDate; ?>" min="<?php echo $today; ?>" />
          </div>

          <div class="field">
            <label for="wol-time"><?php echo t('sched.time'); ?></label>
            <input type="time" id="wol-time" name="time" value="03:00" required />
          </div>
        </div>

        <div class="field js-wol-weekly" hidden>
          <label><?php echo t('sched.days'); ?></label>
          <div class="sched-days">
            <?php for ($day = 1; $day <= 7; $day++) { ?>
              <label class="sched-day">
                <input type="checkbox" name="days[]" value="<?php echo $day; ?>" checked />
                <?php echo t('day.' . $day); ?>
              </label>
            <?php } ?>
          </div>
        </div>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('sched.add'); ?>" />
        </div>
      </form>
      <?php } ?>

      <h2 class="sched-heading"><?php echo t('sched.heading'); ?></h2>

      <?php if (count($schedules) === 0) { ?>
        <p class="sched-empty"><?php echo t('sched.empty'); ?></p>
      <?php } else { ?>
        <div class="sched-list">
          <?php foreach ($schedules as $item) {
              $next = wl_next_run($item);
              $deviceId = (int)$item['device_id'];
              $device = isset($devices[$deviceId]) && is_array($devices[$deviceId]) ? $devices[$deviceId] : array();
              $name = isset($device['name']) && $device['name'] !== '' ? $device['name'] : t('device.fallback', array('%n%' => $deviceId));
          ?>
          <div class="sched-item <?php echo $item['enabled'] ? '' : 'is-disabled'; ?>">
            <div class="sched-item-main">
              <div class="sched-item-title">
                <span class="js-wol-name" data-wol-name="<?php echo htmlspecialchars(wol_wobble($name), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(t('device.fallback', array('%n%' => $deviceId)), ENT_QUOTES, 'UTF-8'); ?></span>
                &ndash; <?php echo htmlspecialchars(wol_schedule_title($item), ENT_QUOTES, 'UTF-8'); ?>
              </div>
              <div class="sched-item-meta">
                <?php echo t('sched.next'); ?>:
                <strong><?php echo htmlspecialchars(wol_next_label($next), ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php if (!$item['enabled']) { ?>
                  <span class="sched-pill"><?php echo t('sched.disabled'); ?></span>
                <?php } ?>
              </div>
            </div>
            <div class="sched-item-actions">
              <form method="post" action="index.php?tab=schedules">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
                <input type="hidden" name="action" value="toggle" />
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>" />
                <button type="submit" class="mini-btn">
                  <?php echo $item['enabled'] ? t('sched.disable') : t('sched.enable'); ?>
                </button>
              </form>
              <form method="post" action="index.php?tab=schedules" data-confirm="<?php echo htmlspecialchars(t('sched.delete.confirm'), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>" />
                <input type="hidden" name="action" value="delete" />
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8'); ?>" />
                <button type="submit" class="mini-btn danger"><?php echo t('sched.delete'); ?></button>
              </form>
            </div>
          </div>
          <?php } ?>
        </div>
      <?php } ?>

      <h2 class="sched-heading"><?php echo t('sched.activity'); ?></h2>
      <?php $activity = wl_load_activity(12); ?>
      <?php if (count($activity) === 0) { ?>
        <p class="sched-empty"><?php echo t('sched.activity.empty'); ?></p>
      <?php } else { ?>
        <ul class="sched-activity">
          <?php foreach ($activity as $entry) {
              $status = isset($entry['status']) ? (string)$entry['status'] : 'error';
          ?>
          <li class="sched-activity-item">
            <span class="sched-activity-time"><?php echo date('Y-m-d H:i', (int)$entry['ts']); ?></span>
            <span class="sched-badge is-<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(t('sched.result.' . $status), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="sched-activity-text"><?php echo htmlspecialchars(isset($entry['message']) ? $entry['message'] : '', ENT_QUOTES, 'UTF-8'); ?></span>
          </li>
          <?php } ?>
        </ul>
      <?php } ?>

      <p class="sched-hint"><?php echo t('sched.hint'); ?></p>

    </div><!-- /panel-schedules -->

    <!-- Footer -->
    <footer class="page-footer status-footer">
      <?php echo t('brand.tagline'); ?>
    </footer>

  </div>
  </div>
  </div>
    <!-- IE6 and IE7 column clearing to simulate equal height -->
    <div class="ym-ie-clearing">&nbsp;</div>
    </div>
  </div>
  </div>

  <!-- Toggle script for the color scheme (dark / light) -->
  <script type="text/javascript">
    (function(){
      var btn = document.getElementById('theme-toggle');
      btn.addEventListener('click', function(){
        var html = document.documentElement;
        var next = (html.getAttribute('data-theme') === 'dark') ? 'light' : 'dark';
        html.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
      });
    })();
  </script>

  <!-- Schedule tab: tab switch, one-time/recurring fields, delete
       confirmation and decoding of the scrambled device names. -->
  <script type="text/javascript">
    (function(){
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      function unWobble(b64) {
        var bin = atob(b64);
        var out = '', pct = '';
        for (var i = 0; i < bin.length; i++) {
          out += String.fromCharCode(bin.charCodeAt(i) ^ ((i % 5) + 7));
        }
        for (var j = 0; j < out.length; j++) {
          pct += '%' + ('0' + out.charCodeAt(j).toString(16)).slice(-2);
        }
        return decodeURIComponent(pct);
      }

      $$('[data-wol-name]').forEach(function(el){
        var name = unWobble(el.getAttribute('data-wol-name') || '');
        if (name) { el.textContent = name; }
      });

      var tabBtns = $$('.js-wol-tab');
      tabBtns.forEach(function(btn){
        btn.addEventListener('click', function(){
          var t = btn.getAttribute('data-wol-tab');
          tabBtns.forEach(function(b){ b.classList.remove('is-active'); });
          btn.classList.add('is-active');
          $$('.wol-panel').forEach(function(p){ p.classList.remove('is-active'); });
          var panel = document.getElementById('panel-' + t);
          if (panel) { panel.classList.add('is-active'); }
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', 'index.php?tab=' + t);
          }
        });
      });

      $$('.wol-form').forEach(function(form){
        var radios = $$('input[name="type"]', form);
        var once   = form.querySelector('.js-wol-once');
        var weekly = form.querySelector('.js-wol-weekly');

        function refresh(){
          var checked = form.querySelector('input[name="type"]:checked');
          var isWeekly = checked && checked.value === 'weekly';
          /* style.display, weil ".field" ein eigenes display hat und das
             hidden-Attribut sonst überschreibt. */
          if (once)   { once.hidden = isWeekly;   once.style.display = isWeekly ? 'none' : ''; }
          if (weekly) { weekly.hidden = !isWeekly; weekly.style.display = isWeekly ? '' : 'none'; }
        }
        radios.forEach(function(r){ r.addEventListener('change', refresh); });
        refresh();
      });

      $$('form[data-confirm]').forEach(function(form){
        form.addEventListener('submit', function(e){
          if (!window.confirm(form.getAttribute('data-confirm'))) {
            e.preventDefault();
          }
        });
      });
    })();
  </script>

  <!-- Confirmation dialog: is the device really to be shut down?
       It is opened by the shutdown button (single device) or by a card
       button in its "shutdown" hover state (several devices). -->
  <div id="shutdown-modal" class="modal-overlay" hidden>
    <div class="modal-box">
      <h2 class="modal-title"><?php echo t('modal.shutdown.title'); ?></h2>
      <p class="modal-text" id="shutdown-name"></p>
      <div class="modal-actions">
        <input type="button" id="shutdown-confirm" class="ok" value="<?php echo t('btn.yes'); ?>" />
        <input type="button" id="shutdown-cancel" class="danger" value="<?php echo t('btn.cancel'); ?>" />
      </div>
    </div>
  </div>

  <!-- Confirmation dialog: is the device really to be rebooted?
       It is opened by the reboot button (single device) or by the square
       reboot button of a card (several devices). -->
  <div id="reboot-modal" class="modal-overlay" hidden>
    <div class="modal-box">
      <h2 class="modal-title"><?php echo t('modal.reboot.title'); ?></h2>
      <p class="modal-text" id="reboot-name"></p>
      <div class="modal-actions">
        <input type="button" id="reboot-confirm" class="ok" value="<?php echo t('btn.yes'); ?>" />
        <input type="button" id="reboot-cancel" class="danger" value="<?php echo t('btn.cancel'); ?>" />
      </div>
    </div>
  </div>

  <!-- Status script: gets the device list from devices.php.
       With exactly ONE device the page shows the big circle.
       With SEVERAL devices it builds one card per device instead
       (same design as in the private project "WoL custom private").
       It then asks device_status.php for every device every 5 seconds. -->
  <script type="text/javascript">
    (function(){
      /* Translated texts for the JavaScript part (provided by PHP). */
      var I18N = <?php echo json_encode($js_i18n); ?>;

      var LIST_URL   = 'scripts/devices.php';
      var STATUS_URL = 'scripts/device_status.php';
      var POLL_MS    = 5000;                /* poll every 5 seconds */
      /* ID of the single-device view (0 while the cards list is active).
         The confirm handlers use it to apply the running-action behaviour
         only to the big circle, never to the cards. */
      var singleDeviceId = 0;

      var ONLINE_MS  = 10000;               /* 10 seconds online without a pause = "online" */

      function key(k, id)   { return 'wol_' + k + '_' + id; }
      function getInt(k, id) {
        return parseInt(window.localStorage.getItem(key(k, id)) || '0', 10) || 0;
      }

      /* Turns a stored start address into one the browser opens WITHOUT
         prepending the current subdirectory (e.g. ".../wol/..."). Without
         this conversion an address like "192.168.0.50:8000" (no scheme)
         would be treated as RELATIVE and would open as
         "<server>/wol/192.168.0.50:8000".
         - Already complete (http://, https://, //...)? => unchanged.
         - Looks like a host (dot and/or port)?        => "//" in front
           (opens with the same scheme as this page).
         - Otherwise (a path)?                        => "/" in front
           (at the server ROOT, not inside the subdirectory). */
      function openDeviceUrl(u) {
        u = String(u || '').trim();
        if (!u) { return u; }
        if (/^[a-z][a-z0-9+.-]*:/i.test(u) || u.indexOf('//') === 0) { return u; }
        if (u.indexOf('/') !== 0 && /[.:]/.test(u)) { return '//' + u; }
        return '/' + u.replace(/^\/+/, '');
      }

      /* Reverses the name scrambling done by the server (see scripts/devices.php:
         byte-level XOR + base64). The names travel only in scrambled form and
         are shown in plain text first here in the browser — so translation
         tools that scan the page see nothing but nonsense strings. */
      function unWobble(b64) {
        var bin = atob(b64);
        var out = '', pct = '';
        for (var i = 0; i < bin.length; i++) {
          out += String.fromCharCode(bin.charCodeAt(i) ^ ((i % 5) + 7));
        }
        /* Interpret the result as UTF-8 so umlauts etc. survive. */
        for (var j = 0; j < out.length; j++) {
          pct += '%' + ('0' + out.charCodeAt(j).toString(16)).slice(-2);
        }
        return decodeURIComponent(pct);
      }

      /* Status words shown for the state (both layouts). */
      var STATUS_LABELS = {
        offline: I18N.statusOffline,
        waiting: I18N.statusWaiting,
        pinged:  I18N.statusPinged,
        online:  I18N.statusOnline,
        redirected: I18N.statusRedirected
      };

      /* ----- Shared shutdown dialog (used by BOTH layouts) -----
         Asks "really shut down?" and then sends the shutdown command
         via SSH (see scripts/startup.php?action=shutdown). */

      var pendingShutdown = null;
      var shutdownModal   = document.getElementById('shutdown-modal');

      function openShutdownConfirm(id, name) {
        pendingShutdown = id;
        document.getElementById('shutdown-name').textContent =
          I18N.modalMsg.replace('%name%', (name !== '' && name) || I18N.deviceFallback.replace('%n%', id));
        shutdownModal.hidden = false;
      }

      function closeShutdownConfirm() {
        shutdownModal.hidden = true;
        pendingShutdown = null;
      }

      /* Puts the big circle into the ORANGE "waiting" look right away
         (the next status poll keeps it there while an action runs). */
      function applyWaitingLook() {
        var bc = document.getElementById('big-circle');
        if (!bc) { return; }
        bc.className = 'big-circle st-waiting';
        document.getElementById('big-ring').className = 'big-ring st-waiting';
        document.getElementById('big-core').className = 'big-core st-waiting';
        document.getElementById('big-text').textContent = I18N.bigChecking;
        document.getElementById('status-line').textContent = I18N.statusWaiting;
        document.getElementById('status-btn').className = 'status-btn st-waiting';
      }

      /* "Yes" / "No" / click on the dimmed edge. */
      document.getElementById('shutdown-confirm').addEventListener('click', function(){
        var id = pendingShutdown;
        var single = (id === singleDeviceId);
        closeShutdownConfirm();
        if (id !== null) {
          window.localStorage.removeItem(key('pinged', id));
          /* Shutdown is running: the start circle becomes an ORANGE dummy
             until the device is offline; the shutdown button BLINKS until
             then (single-device view only – cards keep their behaviour). */
          if (single) {
            document.getElementById('big-circle').setAttribute('data-pending', 'shutdown');
            document.getElementById('shutdown-btn').classList.add('is-running');
            applyWaitingLook();
          }
          fetch('scripts/startup.php?id=' + encodeURIComponent(id) + '&action=shutdown')
            .catch(function(){ /* the shutdown command could not be sent. */ });
        }
      });
      document.getElementById('shutdown-cancel').addEventListener('click', closeShutdownConfirm);
      shutdownModal.addEventListener('click', function(e){
        if (e.target === shutdownModal) { closeShutdownConfirm(); }
      });

      /* ----- Shared reboot dialog (used by BOTH layouts) -----
         Asks "really reboot?" and then sends the reboot command
         via SSH (see scripts/startup.php?action=reboot). */

      var pendingReboot = null;
      var rebootModal   = document.getElementById('reboot-modal');

      function openRebootConfirm(id, name) {
        pendingReboot = id;
        document.getElementById('reboot-name').textContent =
          I18N.modalRebootMsg.replace('%name%', (name !== '' && name) || I18N.deviceFallback.replace('%n%', id));
        rebootModal.hidden = false;
      }

      function closeRebootConfirm() {
        rebootModal.hidden = true;
        pendingReboot = null;
      }

      /* "Yes" / "No" / click on the dimmed edge. */
      document.getElementById('reboot-confirm').addEventListener('click', function(){
        var id = pendingReboot;
        var single = (id === singleDeviceId);
        closeRebootConfirm();
        if (id !== null) {
          window.localStorage.removeItem(key('pinged', id));
          /* Reboot is running: the start circle becomes an ORANGE dummy
             until the device is fully online again; the reboot button
             shows the hover design + a counterclockwise spinning SVG
             (single-device view only – cards keep their behaviour). */
          if (single) {
            document.getElementById('big-circle').setAttribute('data-pending', 'reboot');
            document.getElementById('reboot-btn').classList.add('is-running');
            applyWaitingLook();
          }
          fetch('scripts/startup.php?id=' + encodeURIComponent(id) + '&action=reboot')
            .catch(function(){ /* the reboot command could not be sent. */ });
        }
      });
      document.getElementById('reboot-cancel').addEventListener('click', closeRebootConfirm);
      rebootModal.addEventListener('click', function(e){
        if (e.target === rebootModal) { closeRebootConfirm(); }
      });

      /* ==========================================================
         LAYOUT 1: exactly ONE device  ->  the big status circle.
         ========================================================== */
      function initBigCircle(id, name, shutdown, reboot, startUrl) {
        singleDeviceId = id;
        var circle     = document.getElementById('big-circle');
        var ring       = document.getElementById('big-ring');
        var core       = document.getElementById('big-core');
        var textEl     = document.getElementById('big-text');
        var statusLine = document.getElementById('status-line');
        var statusBtn  = document.getElementById('status-btn');
        var shutBtn    = document.getElementById('shutdown-btn');
        var rebootBtn  = document.getElementById('reboot-btn');
        var actionsEl  = document.getElementById('circle-actions');

        /* Removes both running classes once the action has finished. */
        function clearRunningLook() {
          rebootBtn.classList.remove('is-running');
          shutBtn.classList.remove('is-running');
        }

        /* Circle texts per state. */
        var LABELS = {
          offline: I18N.bigStart,
          waiting: I18N.bigChecking,
          pinged:  I18N.bigWaiting,
          online:  I18N.bigRunning,
          redirected: I18N.bigRedirected
        };

        function setBig(state) {
          var klass = 'st-' + state;
          circle.className     = 'big-circle ' + klass;
          ring.className       = 'big-ring ' + klass;
          core.className       = 'big-core ' + klass;
          textEl.textContent   = LABELS[state] || state;
          statusLine.textContent = STATUS_LABELS[state] || state;
          statusBtn.className  = 'status-btn ' + klass;

          /* Both square action buttons sit side by side (reboot left,
             shutdown right). Each appears only while the device is online
             (or in the orange "waiting" state) AND its function is
             configured; otherwise the recess stays (visibility:hidden).
             While everything is online the start circle stays a GREEN
             dummy – even when shutdown is configured. */
          var onlineish = (state === 'online' || state === 'waiting');
          if (shutBtn) {
            shutBtn.style.visibility = (shutdown && onlineish) ? 'visible' : 'hidden';
          }
          if (rebootBtn) {
            rebootBtn.style.visibility = (reboot && onlineish) ? 'visible' : 'hidden';
          }

          /* The button column only takes space while the device is online
             AND at least one button could be shown. If neither would be
             visible (e.g. while the device is offline) the whole column is
             removed from the layout so the circle sits exactly centered.
             (Otherwise the invisible buttons would still reserve their
             space and push the circle out of center.) */
          if (actionsEl) {
            actionsEl.style.display = (onlineish && (shutdown || reboot)) ? '' : 'none';
          }
        }

        /* Start via WoL — WITHOUT reloading the page, via fetch() (exactly like
           the status requests, which are known to work). The circle turns
           yellow ("waiting") immediately. The click handler above decides
           when the wake is allowed (a running device without shutdown
           stays in its green design). */
        function doWake() {
          window.localStorage.setItem(key('pinged', id), String(Date.now()));
          setBig('pinged');
          fetch('scripts/startup.php?id=' + encodeURIComponent(id))
            .catch(function(){ /* the packet could not be sent. */ });
        }

/* The whole circle is the start button. While the device is
           reachable ("online" green or "waiting" orange) a click does
           nothing – the circle is then a dummy WITHOUT a function:
           it never opens the shutdown confirmation (that is the shutdown
           button's job) and never wakes a running device. */
        circle.addEventListener('click', function(){
          var st = circle.className;
          var running = st.indexOf('st-online') !== -1
                     || st.indexOf('st-waiting') !== -1;
          if (running) {
            return;
          }
          if (circle.getAttribute('data-pending')) {
            /* An action is running: the circle stays a coloured dummy. */
            return;
          }
          if (startUrl) {
            /* A device WITHOUT WoL: open its start address instead of
              sending a packet. The circle turns GRAY ("redirected")
              immediately, the address opens in a NEW TAB. */
            setBig('redirected');
            window.open(openDeviceUrl(startUrl), '_blank', 'noopener');
            return;
          }
          doWake();
        });

        /* Clicking the shutdown button asks for confirmation first. */
        if (shutBtn) {
          shutBtn.addEventListener('click', function(){
            openShutdownConfirm(id, name);
          });
        }

        /* Clicking the reboot button asks for confirmation first. */
        if (rebootBtn) {
          rebootBtn.addEventListener('click', function(){
            openRebootConfirm(id, name);
          });
        }

        function updateStatus() {
          fetch(STATUS_URL + '?id=' + encodeURIComponent(id))
            .then(function(r){ return r.json(); })
            .then(function(d){
              var now = Date.now();
              var online = !!d.online;

              /* How long has the device been online without a pause? */
              if (online) {
                if (!getInt('online', id)) { window.localStorage.setItem(key('online', id), String(now)); }
              } else {
                window.localStorage.removeItem(key('online', id));
              }

              var onlineSince = getInt('online', id);


              var online10s   = online && onlineSince > 0 && (now - onlineSince) >= ONLINE_MS;


              var pingedAt    = getInt('pinged', id);



              /* A CONFIRMED reboot/shutdown keeps the circle an ORANGE dummy:


                 - shutdown runs until the device is OFFLINE (then the normal


                   logic shows red + the initial state again),


                 - reboot runs until the device is FULLY online again (10s rule).


                 The attribute is set by the confirm handlers (single-device view). */


              var pend = circle.getAttribute('data-pending');


              if (pend === 'shutdown') {


                if (!online) {


                  circle.removeAttribute('data-pending');


                  clearRunningLook();


                } else {


                  setBig('waiting');


                  return;


                }


              } else if (pend === 'reboot') {


                if (online10s) {


                  circle.removeAttribute('data-pending');


                  clearRunningLook();


                } else {


                  setBig('waiting');


                  return;


                }


              }

              /* If the device is reachable right now but has not been online
                 for 10 seconds without a pause, the intermediate state
                 "waiting" (orange) applies — e.g. when opening the page.
                 EXCEPTION: a device that was just woken (yellow) switches
                 straight to green as soon as it is online again. */
              if (online10s)                  { setBig('online'); }
              else if (online && pingedAt > 0) { setBig('online'); }
              else if (online)                { setBig('waiting'); }
              else if (pingedAt > 0)          { setBig('pinged'); }
              else                            { setBig('offline'); }
            })
            .catch(function(){ setBig('offline'); });
        }

        var now  = Date.now();
        var onlineSince = getInt('online', id);

        /* Show what is already known immediately, without waiting for the first request. */
        if (onlineSince > 0 && (now - onlineSince) >= ONLINE_MS)  { setBig('online'); }
        else if (getInt('pinged', id) > 0)                        { setBig('pinged'); }
        else                                                      { setBig('offline'); }

        updateStatus();
        setInterval(updateStatus, POLL_MS);
      }

      /* ==========================================================
         LAYOUT 2: several devices  ->  one card per device.
         Each card shows the device name, its state and a start
         button (design from "WoL custom private").
         ========================================================== */
      var listBox = document.getElementById('device-list');

      /* state: 'offline' | 'waiting' | 'pinged' | 'online' */
      function setStateRow(row, state) {
        var box = row.querySelector('.device-status');
        box.classList.remove('status-offline', 'status-waiting', 'status-pinged', 'status-online', 'status-redirected');
        box.classList.add('status-' + state);
        box.querySelector('.status-text').textContent = STATUS_LABELS[state] || state;

        var btn = row.querySelector('input[type="submit"]');
        if (btn) {
          btn.classList.remove('st-offline', 'st-waiting', 'st-pinged', 'st-online', 'st-redirected', 'shutdown-mode');
          btn.classList.add('st-' + state);

          /* The button text depends on the state:
             - online        -> "running" (green)
             - anything else -> "start"
             A shutdown-capable online device shows the red "shutdown"
             button ONLY while the mouse hovers over it (or it has the
             focus) — the handlers in buildRow() add the class
             "shutdown-mode" for that. A click then asks for confirmation. */
          row.setAttribute('data-state', state);
          if (state === 'online') {
            btn.value = I18N.cardRunning;
            /* A status update runs every 5 seconds. If the mouse is still
               over the button (or it still has the focus), the "shutdown"
               reveal is immediately re-applied. */
            if (row.getAttribute('data-shutdown') === '1' && btn.matches(':hover, :focus')) {
              btn.value = I18N.shutdownBtn;
              btn.classList.add('shutdown-mode');
            }
          } else {
            btn.value = I18N.cardStart;
          }
        }

        /* The square reboot button (right of the start button) appears only
           while the device is online AND reboot is configured. When it is
           NOT shown it stays in place invisibly (visibility:hidden) so the
           start button keeps its recess (it stays indented). */
        var rebootBtn = row.querySelector('.reboot-btn');
        if (rebootBtn) {
          rebootBtn.style.visibility =
            (row.getAttribute('data-reboot') === '1' && state === 'online') ? 'visible' : 'hidden';
        }
      }

      function buildRow(device) {
        var id = device.id;
        /* The scrambled name is unscrambled here in the browser (see
           unWobble()) and reused for the card and the shutdown dialog. */
        var displayName = unWobble(device.name || '');

        var row = document.createElement('div');
        row.className = 'device-card';
        row.setAttribute('data-id', id);
        /* Saves whether remote shutdown is configured for this device
           (see device_config.php). */
        row.setAttribute('data-shutdown', device.shutdown ? '1' : '0');
        /* Saves whether remote reboot is configured for this device. */
        row.setAttribute('data-reboot', device.reboot ? '1' : '0');
        /* Saves the start address of a device WITHOUT WoL (empty string =
           normal Wake-on-LAN device, see devices.php: "WoL wins over URL"). */
        row.setAttribute('data-url', device.url || '');

        var h3 = document.createElement('h3');
        h3.className = 'device-name';
        h3.textContent = displayName || I18N.deviceFallback.replace('%n%', id);

        var box = document.createElement('span');
        box.className = 'device-status status-offline';
        var dot = document.createElement('span');
        dot.className = 'status-dot';
        var txt = document.createElement('span');
        txt.className = 'status-text';
        txt.textContent = I18N.statusOffline;
        box.appendChild(dot);
        box.appendChild(txt);

        var form = document.createElement('form');
        var input = document.createElement('input');
        input.type  = 'submit';
        input.value = I18N.cardStart;
        form.appendChild(input);

        /* The square reboot button: right of the start button, same height,
           no text – just the "Site reload" pictogram (reload.svg). It is
           shown by setStateRow() only while the device is online AND reboot
           is configured. Clicking asks for confirmation first. */
        var rebootBtn = document.createElement('button');
        rebootBtn.type = 'button';
        rebootBtn.className = 'reboot-btn';
        var rebootIcon = document.createElement('img');
        rebootIcon.src = '../systemdata/images/Buttons_etc/reload.svg';
        rebootIcon.alt = '';
        rebootBtn.appendChild(rebootIcon);
        rebootBtn.setAttribute('aria-label', I18N.rebootAria);
        rebootBtn.setAttribute('title', I18N.rebootAria);
        rebootBtn.addEventListener('click', function(){
          if (row.getAttribute('data-reboot') === '1') { openRebootConfirm(id, displayName); }
        });

        /* Hover / focus trick of a shutdown-capable online device: as long
           as the mouse hovers over the button (or it has the focus) it turns
           into the red "shutdown" button (class "shutdown-mode", CSS danger
           look). Otherwise it stays a normal green "running" button. The
           reveal only happens while the device is online AND shutdown is
           configured (data-shutdown="1"). */
        function setShutdownLook(on) {
          var online  = row.getAttribute('data-state') === 'online';
          var capable = row.getAttribute('data-shutdown') === '1';
          if (on) {
            if (online && capable) { input.value = I18N.shutdownBtn; input.classList.add('shutdown-mode'); }
          } else {
            if (online) { input.value = I18N.cardRunning; }
            input.classList.remove('shutdown-mode');
          }
        }
        input.addEventListener('mouseenter', function(){ setShutdownLook(true); });
        input.addEventListener('mouseleave', function(){ setShutdownLook(false); });
        input.addEventListener('focus',      function(){ setShutdownLook(true); });
        input.addEventListener('blur',       function(){ setShutdownLook(false); });

        /* A click on the button does three different things depending on
           the state:
           - shutdown-mode (device online + shutdown configured, hover):
             ask for confirmation first (see dialog below).
           - device online (green) WITHOUT shutdown configured:
             do nothing — the button stays in the green "online" design.
           - device offline: wake it via Wake-on-LAN. */
        form.addEventListener('submit', function(e){
          e.preventDefault();

          if (input.classList.contains('shutdown-mode')) {
            openShutdownConfirm(id, displayName);
            return;
          }
          /* Device reachable ("online" green, or "waiting" orange)
             WITHOUT shutdown configured: do nothing — the button stays
             in its current design. */
          if (row.getAttribute('data-shutdown') !== '1') {
            var state = row.getAttribute('data-state');
            if (state === 'online' || state === 'waiting') { return; }
          }
          wakeRow(row);
        });

        /* State box, start button and reboot button hang together in ONE group.
           On the desktop they stand next to each other on the right, on a
           phone they stack (start button first, state underneath). The
           start button and the reboot button always stay directly side by
           side inside ".btn-group". */
        var actions = document.createElement('div');
        actions.className = 'device-actions';
        var btnGroup = document.createElement('div');
        btnGroup.className = 'btn-group';
        btnGroup.appendChild(form);
        btnGroup.appendChild(rebootBtn);
        actions.appendChild(box);
        actions.appendChild(btnGroup);

        row.appendChild(h3);
        row.appendChild(actions);
        listBox.appendChild(row);
        return row;
      }

      /* Start a card device via Wake-on-LAN — WITHOUT reloading the page.
         The button turns yellow ("woken") immediately. A device WITHOUT
         WoL (start address in data-url) opens that address instead: the
         button turns GRAY ("redirected") and the address opens in a NEW
         TAB. */
      function wakeRow(row) {
        var id = row.getAttribute('data-id');
        var startUrl = row.getAttribute('data-url');

        if (startUrl) {
          setStateRow(row, 'redirected');
          window.open(openDeviceUrl(startUrl), '_blank', 'noopener');
          return;
        }

        window.localStorage.setItem(key('pinged', id), String(Date.now()));
        setStateRow(row, 'pinged');
        fetch('scripts/startup.php?id=' + encodeURIComponent(id))
          .catch(function(){ /* the packet could not be sent. */ });
      }

      function updateRow(row) {
        var id = row.getAttribute('data-id');

        fetch(STATUS_URL + '?id=' + encodeURIComponent(id))
          .then(function(r){ return r.json(); })
          .then(function(d){
            var now = Date.now();
            var online = !!d.online;

            /* How long has the device been online without a pause? */
            if (online) {
              if (!getInt('online', id)) { window.localStorage.setItem(key('online', id), String(now)); }
            } else {
              window.localStorage.removeItem(key('online', id));
            }

            var onlineSince = getInt('online', id);
            var online10s   = online && onlineSince > 0 && (now - onlineSince) >= ONLINE_MS;
            var pingedAt    = getInt('pinged', id);

            /* A device that was just woken (yellow) switches straight to
             green as soon as it is online again — the orange intermediate
             state only applies when the page is opened. */
            if (online10s)                  { setStateRow(row, 'online'); }
            else if (online && pingedAt > 0) { setStateRow(row, 'online'); }
            else if (online)                { setStateRow(row, 'waiting'); }
            else if (pingedAt > 0)          { setStateRow(row, 'pinged'); }
            else                            { setStateRow(row, 'offline'); }
          })
          .catch(function(){ setStateRow(row, 'offline'); });
      }

      function initDeviceList(list) {
        var rows = [];

        for (var i = 0; i < list.length; i++) {
          var row = buildRow(list[i]);
          var id  = row.getAttribute('data-id');
          var now = Date.now();
          var onlineSince = getInt('online', id);

          /* Show what is already known immediately, without waiting for the first request. */
          if (onlineSince > 0 && (now - onlineSince) >= ONLINE_MS)  { setStateRow(row, 'online'); }
          else if (getInt('pinged', id) > 0)                        { setStateRow(row, 'pinged'); }
          else                                                      { setStateRow(row, 'offline'); }

          updateRow(row);
          rows.push(row);
        }

        setInterval(function(){
          for (var j = 0; j < rows.length; j++) { updateRow(rows[j]); }
        }, POLL_MS);
      }

      fetch(LIST_URL)
        .then(function(r){ return r.json(); })
        .then(function(list){
          if (!list || !list.length) { return; }

          if (list.length === 1) {
            /* ONLY one device in the config: the big circle. */
            initBigCircle(list[0].id, unWobble(list[0].name || ''), !!list[0].shutdown, !!list[0].reboot, list[0].url || '');
          } else {
            /* SEVERAL devices in the config: hide the circle layout (status
               line + the whole wrapper incl. the action buttons) and build
               one card per device instead. */
            document.getElementById('status-row').style.display  = 'none';
            document.getElementById('circle-wrap').style.display = 'none';
            initDeviceList(list);
          }
        })
        .catch(function(){
          /* Device list could not be loaded — the circle simply stays "offline". */
        });
    })();
  </script>

  </body>
</html>