<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   WOL SCHEDULE - SHARED LIBRARY
   ============================================================================
   Used by the status page (index.php) and by the background scheduler
   (scripts/scheduler.php). It contains:
     - where the data files live (project root / data/)
     - loading and saving the WoL-start schedules (JSON, file lock)
     - next-run calculation and due detection
     - loading the device list without triggering the web login guard
     - the activity log and the scheduler heartbeat
   ============================================================================ */

require_once __DIR__ . '/wol-send.php';

/* Seconds a missed schedule may still run (server was busy or just started).
   Older one-time entries are marked as "missed" and removed. */
define('WL_GRACE_SECONDS', 600);

/* How many activity entries are kept in data/activity.json. */
define('WL_ACTIVITY_LIMIT', 200);

/* ------------------------------------------------------------------ */
/*  Time zone                                                          */
/* ------------------------------------------------------------------ */

function wl_timezone_init() {
    $candidates = array();

    $env = getenv('WOL_SCHEDULE_TZ');
    if (is_string($env) && $env !== '') {
        $candidates[] = $env;
    }

    $system = @file_get_contents('/etc/timezone');
    if (is_string($system) && trim($system) !== '') {
        $candidates[] = trim($system);
    }

    $local = @readlink('/etc/localtime');
    if (is_string($local) && preg_match('#zoneinfo/(.+)$#', $local, $m)) {
        $candidates[] = $m[1];
    }

    $valid = timezone_identifiers_list();
    foreach ($candidates as $tz) {
        if (in_array($tz, $valid, true)) {
            date_default_timezone_set($tz);
            return;
        }
    }
}

wl_timezone_init();

/* ------------------------------------------------------------------ */
/*  Paths                                                              */
/* ------------------------------------------------------------------ */

function wl_data_dir() {
    return dirname(__DIR__, 2) . '/data';
}

function wl_schedule_file() {
    return wl_data_dir() . '/wol-schedules.json';
}

function wl_activity_file() {
    return wl_data_dir() . '/activity.json';
}

function wl_lock_file() {
    return wl_data_dir() . '/scheduler.lock';
}

function wl_heartbeat_file() {
    return wl_data_dir() . '/heartbeat';
}

function wl_ensure_data() {
    $dir = wl_data_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    @chmod($dir, 0700);

    $ht = $dir . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "# Made with Open Code (AI) for the world\n"
            . "# Never serve the scheduler data files directly.\n"
            . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
    }

    if (!file_exists(wl_schedule_file())) {
        wl_write_json(wl_schedule_file(), array('items' => array()));
    }
    if (!file_exists(wl_activity_file())) {
        wl_write_json(wl_activity_file(), array());
    }
}

function wl_write_json($path, $value) {
    $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) { return false; }
    $tmp = $path . '.tmp';
    $ok = @file_put_contents($tmp, $json . "\n", LOCK_EX);
    if ($ok === false) { return false; }
    @chmod($tmp, 0600);
    return @rename($tmp, $path);
}

function wl_with_lock($callback) {
    wl_ensure_data();
    $fh = @fopen(wl_lock_file(), 'c');
    if (!$fh) {
        throw new RuntimeException('Cannot open the scheduler lock file.');
    }
    @chmod(wl_lock_file(), 0600);
    @flock($fh, LOCK_EX);
    try {
        return $callback();
    } finally {
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }
}

/* ------------------------------------------------------------------ */
/*  Devices                                                            */
/* ------------------------------------------------------------------ */

/* Loads the device array without running the web login guard. */
function wl_load_devices() {
    $file = dirname(__DIR__) . '/settings/device_config.php';
    $DEVICES = array();
    if (is_file($file)) {
        $WOL_SKIP_AUTH = true;
        include $file;
    }
    return is_array($DEVICES) ? $DEVICES : array();
}

function wl_device_name($id, $device) {
    if (isset($device['name']) && $device['name'] !== '') {
        return $device['name'];
    }
    return 'Device ' . $id;
}

/* Devices that can really be started via Wake-on-LAN. */
function wl_wol_devices($devices) {
    $out = array();
    foreach ($devices as $id => $device) {
        if (!is_array($device)) { continue; }
        $canWol = !array_key_exists('can_wol', $device) || !empty($device['can_wol']);
        $mac = isset($device['mac']) ? trim((string)$device['mac']) : '';
        if ($canWol && $mac !== '') {
            $out[$id] = $device;
        }
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/*  Schedules                                                          */
/* ------------------------------------------------------------------ */

function wl_load_schedules() {
    wl_ensure_data();
    $raw = @file_get_contents(wl_schedule_file());
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
        $data = array('items' => array());
    }

    $out = array();
    foreach ($data['items'] as $item) {
        if (!is_array($item)) { continue; }
        $type = isset($item['type']) && $item['type'] === 'weekly' ? 'weekly' : 'once';
        $time = isset($item['time']) ? (string)$item['time'] : '';
        $date = isset($item['date']) ? (string)$item['date'] : '';
        $days = isset($item['days']) && is_array($item['days']) ? array_values(array_map('intval', $item['days'])) : array();
        $days = array_values(array_filter($days, function ($d) { return $d >= 1 && $d <= 7; }));
        sort($days);

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) { continue; }
        if ($type === 'once' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { continue; }
        if ($type === 'weekly' && count($days) === 0) { continue; }
        if (!isset($item['device_id'])) { continue; }

        $out[] = array(
            'id'        => isset($item['id']) && $item['id'] !== '' ? (string)$item['id'] : wl_new_id(),
            'device_id' => (int)$item['device_id'],
            'type'      => $type,
            'date'      => $type === 'once' ? $date : '',
            'time'      => $time,
            'days'      => $type === 'weekly' ? $days : array(),
            'enabled'   => !isset($item['enabled']) || !empty($item['enabled']),
            'created'   => isset($item['created']) ? (int)$item['created'] : time(),
            'last_run'  => isset($item['last_run']) && $item['last_run'] !== '' ? (string)$item['last_run'] : null,
        );
    }
    return $out;
}

function wl_save_schedules($items) {
    return wl_write_json(wl_schedule_file(), array('items' => array_values($items)));
}

function wl_new_id() {
    return 'wol_' . bin2hex(random_bytes(8));
}

/* Adds one schedule. Returns the new id or an error message string. */
function wl_add_schedule($deviceId, $type, $date, $time, $days) {
    $deviceId = (int)$deviceId;
    if ($deviceId <= 0) {
        return 'invalid.device';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
        return 'invalid.time';
    }

    $type = $type === 'weekly' ? 'weekly' : 'once';
    $date = trim((string)$date);

    if ($type === 'once') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return 'invalid.date';
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
        if (!$dt || $dt->format('Y-m-d H:i') !== $date . ' ' . $time) {
            return 'invalid.date';
        }
        if ($dt->getTimestamp() <= time()) {
            return 'invalid.past';
        }
        $days = array();
    } else {
        $date = '';
        $days = is_array($days) ? array_values(array_unique(array_map('intval', $days))) : array();
        $days = array_values(array_filter($days, function ($d) { return $d >= 1 && $d <= 7; }));
        sort($days);
        if (count($days) === 0) {
            return 'invalid.days';
        }
    }

    $saved = wl_with_lock(function () use ($deviceId, $type, $date, $time, $days) {
        $items = wl_load_schedules();
        $id = wl_new_id();
        $items[] = array(
            'id'        => $id,
            'device_id' => $deviceId,
            'type'      => $type,
            'date'      => $date,
            'time'      => $time,
            'days'      => $days,
            'enabled'   => true,
            'created'   => time(),
            'last_run'  => null,
        );
        wl_save_schedules($items);
        return $id;
    });

    return $saved;
}

function wl_delete_schedule($id) {
    return wl_with_lock(function () use ($id) {
        $items = wl_load_schedules();
        $before = count($items);
        $items = array_values(array_filter($items, function ($item) use ($id) {
            return $item['id'] !== $id;
        }));
        if (count($items) !== $before) {
            wl_save_schedules($items);
            return true;
        }
        return false;
    });
}

function wl_toggle_schedule($id) {
    return wl_with_lock(function () use ($id) {
        $items = wl_load_schedules();
        foreach ($items as $i => $item) {
            if ($item['id'] === $id) {
                $items[$i]['enabled'] = !$item['enabled'];
                wl_save_schedules($items);
                return true;
            }
        }
        return false;
    });
}

/* Unix timestamp of the next run, or null when disabled/impossible. */
function wl_next_run($item, $now = null) {
    if (empty($item['enabled'])) { return null; }
    if ($now === null) { $now = time(); }

    $time = $item['time'];
    list($hour, $minute) = array_map('intval', explode(':', $time));

    if ($item['type'] === 'once') {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $item['date'] . ' ' . $time);
        return $dt ? $dt->getTimestamp() : null;
    }

    $days = isset($item['days']) && is_array($item['days']) ? $item['days'] : array();
    if (count($days) === 0) { return null; }

    $base = (new DateTimeImmutable())->setTimestamp($now);
    for ($offset = 0; $offset <= 7; $offset++) {
        $candidate = $base->modify('+' . $offset . ' days')->setTime($hour, $minute, 0);
        $weekday = (int)$candidate->format('N');
        if (!in_array($weekday, $days, true)) { continue; }
        if ($candidate->getTimestamp() > $now) {
            return $candidate->getTimestamp();
        }
    }
    return null;
}

function wl_due_state($item, $now = null) {
    if (empty($item['enabled'])) {
        return array('due' => false, 'missed' => false, 'slot' => null);
    }
    if ($now === null) { $now = time(); }

    $time = $item['time'];
    list($hour, $minute) = array_map('intval', explode(':', $time));

    if ($item['type'] === 'once') {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $item['date'] . ' ' . $time);
        if (!$dt) { return array('due' => false, 'missed' => false, 'slot' => null); }
        $slot = $dt->getTimestamp();
        if ($slot > $now) {
            return array('due' => false, 'missed' => false, 'slot' => $slot);
        }
        if (($now - $slot) <= WL_GRACE_SECONDS) {
            return array('due' => true, 'missed' => false, 'slot' => $slot);
        }
        return array('due' => false, 'missed' => true, 'slot' => $slot);
    }

    $days = isset($item['days']) && is_array($item['days']) ? $item['days'] : array();
    $base = (new DateTimeImmutable())->setTimestamp($now);
    $slotDt = $base->setTime($hour, $minute, 0);
    $weekday = (int)$slotDt->format('N');
    if (!in_array($weekday, $days, true)) {
        return array('due' => false, 'missed' => false, 'slot' => null);
    }

    $slot = $slotDt->getTimestamp();
    if ($slot > $now || ($now - $slot) > WL_GRACE_SECONDS) {
        return array('due' => false, 'missed' => false, 'slot' => $slot);
    }

    $slotDay = date('Y-m-d', $slot);
    if (!empty($item['last_run']) && substr((string)$item['last_run'], 0, 10) === $slotDay) {
        return array('due' => false, 'missed' => false, 'slot' => $slot);
    }

    return array('due' => true, 'missed' => false, 'slot' => $slot);
}

function wl_describe($item) {
    $deviceText = 'device #' . (int)$item['device_id'];
    if ($item['type'] === 'weekly') {
        return 'weekly ' . implode(',', $item['days']) . ' at ' . $item['time'] . ' (' . $deviceText . ')';
    }
    return 'once ' . $item['date'] . ' at ' . $item['time'] . ' (' . $deviceText . ')';
}

/* Processes all due schedules once. Returns the handled entries. */
function wl_process_due($now = null) {
    if ($now === null) { $now = time(); }
    $handled = array();

    wl_with_lock(function () use ($now, &$handled) {
        $items = wl_load_schedules();
        $keep = array();
        $changed = false;

        foreach ($items as $item) {
            $state = wl_due_state($item, $now);

            if ($state['missed']) {
                $handled[] = array('item' => $item, 'outcome' => 'missed');
                $changed = true;
                continue;
            }

            if ($state['due']) {
                $handled[] = array('item' => $item, 'outcome' => 'due');
                if ($item['type'] === 'weekly') {
                    $item['last_run'] = date('Y-m-d H:i:s', $now);
                    $keep[] = $item;
                }
                $changed = true;
                continue;
            }

            $keep[] = $item;
        }

        if ($changed) { wl_save_schedules($keep); }
    });

    if (count($handled) === 0) { return $handled; }

    $devices = wl_load_devices();
    $dryRun = getenv('WOL_SCHEDULER_DRY_RUN') === '1';

    foreach ($handled as $entry) {
        $item = $entry['item'];
        if ($entry['outcome'] === 'missed') {
            wl_log_activity('missed',
                'Missed ' . wl_describe($item) . ' (more than 10 minutes late).',
                'scheduler');
            continue;
        }

        $id = (int)$item['device_id'];
        if (!isset($devices[$id]) || !is_array($devices[$id])) {
            wl_log_activity('error', 'Failed to start ' . wl_describe($item)
                . ': device not found.', 'scheduler');
            continue;
        }

        $device = $devices[$id];
        $name = wl_device_name($id, $device);
        $mac = isset($device['mac']) ? trim((string)$device['mac']) : '';

        if ($dryRun) {
            wl_log_activity('dry', 'Dry run: would start "' . $name . '" - '
                . wl_describe($item), 'scheduler');
            continue;
        }

        $err = '';
        if (wol_send_mac($mac, $err)) {
            wl_log_activity('ok', 'Started "' . $name . '" - ' . wl_describe($item),
                'scheduler');
        } else {
            wl_log_activity('error', 'Failed to start "' . $name . '" - '
                . wl_describe($item) . ': ' . $err, 'scheduler');
        }
    }

    return $handled;
}

/* ------------------------------------------------------------------ */
/*  Activity log                                                       */
/* ------------------------------------------------------------------ */

function wl_load_activity($limit = 20) {
    wl_ensure_data();
    $raw = @file_get_contents(wl_activity_file());
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) { $data = array(); }

    $out = array();
    for ($i = count($data) - 1; $i >= 0; $i--) {
        if (!is_array($data[$i])) { continue; }
        $out[] = $data[$i];
        if (count($out) >= $limit) { break; }
    }
    return $out;
}

function wl_log_activity($status, $message, $source = 'web') {
    wl_with_lock(function () use ($status, $message, $source) {
        $data = array();
        $raw = @file_get_contents(wl_activity_file());
        $decoded = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($decoded)) { $data = $decoded; }

        $data[] = array(
            'ts'      => time(),
            'status'  => $status,
            'source'  => $source,
            'message' => $message,
        );
        if (count($data) > WL_ACTIVITY_LIMIT) {
            $data = array_slice($data, -WL_ACTIVITY_LIMIT);
        }
        wl_write_json(wl_activity_file(), $data);
    });
}

/* ------------------------------------------------------------------ */
/*  Scheduler heartbeat                                                */
/* ------------------------------------------------------------------ */

function wl_write_heartbeat() {
    wl_ensure_data();
    @file_put_contents(wl_heartbeat_file(), (string)time(), LOCK_EX);
    @chmod(wl_heartbeat_file(), 0600);
}

function wl_scheduler_alive($maxAge = 60) {
    $file = wl_heartbeat_file();
    if (!file_exists($file)) { return false; }
    $last = (int)@file_get_contents($file);
    return $last > 0 && (time() - $last) <= $maxAge;
}
