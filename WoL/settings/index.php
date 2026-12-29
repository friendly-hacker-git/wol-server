<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   SETTINGS  (public version "WoL")
   ============================================================================
Protected by the PHP login (php-auth.php). Only users with the SETTINGS
   permission (see the checkbox per user / settings/php-auth-config.php)
   may open this page – everyone else is sent back to the status page.

   This page lets you manage everything through the UI:
     - Tab "Devices": add, edit, move, delete the devices
                      (stored in settings/device_config.php)
     - Tab "Users":  add, edit, delete the login users
                      (stored in settings/php-auth-config.php)
                     + the checkbox "settings access" per user
     - Tab "Server": port of the own web server
                      (stored in settings/server-config.php)
     - Tab "Access": switch the web UI between "public" (all interfaces)
        and "local only" (localhost / 127.0.0.1).

   The page reads the current values from the config files and writes them
   back when you press "Save". The config files are plain PHP, so they stay
   readable and editable by hand.
   ============================================================================ */

/* Access guard FIRST: enforces the "local only" setting ("Access" tab)
   on every request, also under Apache. */
require __DIR__ . '/../scripts/access-guard.php';

require __DIR__ . '/../scripts/php-auth.php';
php_auth_guard_settings();
require __DIR__ . '/../scripts/autotranslate/i18n.php';

/* ------------------------------------------------------------------ */
/*  Helpers                                                            */
/* ------------------------------------------------------------------ */

/* Reads the device list back from the config file (array of arrays).  */
function load_devices() {
    $DEVICES = array();
    if (file_exists(__DIR__ . '/device_config.php')) {
        include __DIR__ . '/device_config.php';
    }
    return is_array($DEVICES) ? $DEVICES : array();
}

/* Reads the user list back from the config file (array of arrays).    */
function load_users() {
    $AUTH_USERS = array();
    if (file_exists(__DIR__ . '/php-auth-config.php')) {
        include __DIR__ . '/php-auth-config.php';
    }
    return is_array($AUTH_USERS) ? $AUTH_USERS : array();
}

/* Reads the SETTINGS permission list (which users may open this page). */
function load_settings_users() {
    $AUTH_SETTINGS_USERS = array();
    if (file_exists(__DIR__ . '/php-auth-config.php')) {
        include __DIR__ . '/php-auth-config.php';
    }
    return is_array($AUTH_SETTINGS_USERS) ? $AUTH_SETTINGS_USERS : array();
}

/* Builds the printed PHP array for the DEVICE file. Indices run 1..N. */
function render_devices_php($devices) {
    $out  = "<?php\n";
    $out .= "/* ============================================================================\n";
    $out .= "   Made with Open Code (AI) for the world\n";
    $out .= "   DEVICE CONFIGURATION - written by the settings page (settings/index.php)\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "/* The background scheduler loads this file without a browser session. */\n";
    $out .= "if (empty(\$WOL_SKIP_AUTH)) {\n";
    $out .= "    require_once __DIR__ . '/../scripts/php-auth.php';\n";
    $out .= "    php_auth_guard();\n";
    $out .= "}\n\n";
    $out .= "\$DEVICES = array(\n";

    $i = 1;
    foreach ($devices as $d) {
        $name = isset($d['name']) ? $d['name'] : '';
        $mac  = isset($d['mac'])  ? $d['mac']  : '';
        $ip   = isset($d['ip'])   ? $d['ip']   : '';
        $shut    = !empty($d['shutdown_on_lan']) ? 'true' : 'false';
        $reboot  = !empty($d['reboot_on_lan'])   ? 'true' : 'false';
        $u    = isset($d['ssh_user']) ? $d['ssh_user'] : '';
        $p    = isset($d['ssh_pass']) ? $d['ssh_pass'] : '';
        /* Start mode: WoL (default) OR start via web UI / URL.
           WoL wins over the URL if both should be set. */
        $canWol = !array_key_exists('can_wol', $d) ? true : !empty($d['can_wol']);
        $viaUrl = !empty($d['start_via_url']);
        $url    = isset($d['url']) ? $d['url'] : '';

        $out .= "    $i => array(\n";
        $out .= "        'name' => " . var_export($name, true) . ",\n";
        $out .= "        'mac'  => " . var_export($mac, true) . ",\n";
        $out .= "        'ip'   => " . var_export($ip, true) . ",\n";
        $out .= "        'can_wol'         => " . ($canWol ? 'true' : 'false') . ",\n";
        $out .= "        'start_via_url'   => " . ($viaUrl ? 'true' : 'false') . ",\n";
        $out .= "        'url'             => " . var_export($url, true) . ",\n";
        $out .= "        'shutdown_on_lan' => $shut,\n";
        $out .= "        'reboot_on_lan'   => $reboot,\n";
        $out .= "        'ssh_user'        => " . var_export($u, true) . ",\n";
        $out .= "        'ssh_pass'        => " . var_export($p, true) . ",\n";
        $out .= "    ),\n";
        $i++;
    }

    $out .= ");\n";
    return $out;
}

/* Builds the printed PHP file for the USER list + SETTINGS permission. */
function render_users_php($users, $settingsUsers, $bypass) {
    $out  = "<?php\n";
    $out .= "/* ============================================================================\n";
    $out .= "   Made with Open Code (AI) for the world\n";
    $out .= "   LOGIN CREDENTIALS - written by the settings page (settings/index.php)\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "/* USERNAME => PASSWORD */\n";
    $out .= "\$AUTH_USERS = array(\n";

    foreach ($users as $name => $pass) {
        $out .= "    " . var_export($name, true) . ' => ' . var_export($pass, true) . ",\n";
    }

    $out .= ");\n\n";
    $out .= "/* Users listed here may also open the settings page. */\n";
    $out .= "\$AUTH_SETTINGS_USERS = array(\n";

    foreach ($settingsUsers as $name => $v) {
        $out .= "    " . var_export($name, true) . " => 1,\n";
    }

    $out .= ");\n\n";
    $out .= "/* Login shown (false, default) or bypassed (true = the whole page\n";
    $out .= "   opens without any login - \"Access\" tab). */\n";
    $out .= "\$AUTH_BYPASS = " . (!empty($bypass) ? 'true' : 'false') . ";\n";
    return $out;
}

/* Builds the printed PHP file for the TRANSLATION settings. */
function render_translation_php($engine, $url) {
    $out  = "<?php\n";
    $out .= "/* ============================================================================\n";
    $out .= "   Made with Open Code (AI) for the world\n";
    $out .= "   TRANSLATION ENGINE CONFIG - written by the settings page (settings/index.php)\n";
    $out .= "   ============================================================================ */\n";
    $out .= "/* \$TRANSLATION_ENGINE decides which service translates the UI texts:\n";
    $out .= "      'auto'            -> LibreTranslate if reachable, otherwise\n";
    $out .= "                           MyMemory, then Google Cloud Translate\n";
    $out .= "      'mymemory'        -> always MyMemory (free web service)\n";
    $out .= "      'libretranslate'  -> always the own LibreTranslate server\n";
    $out .= "                           (\$LIBRETRANSLATE_URL)\n";
    $out .= "      'google'          -> always Google Cloud Translate\n";
    $out .= "      'none'            -> no translation (always English)\n";
    $out .= " */\n\n";
    $out .= "\$TRANSLATION_ENGINE = " . var_export($engine, true) . ";\n";
    $out .= "\n";
    $out .= "\$LIBRETRANSLATE_URL = " . var_export($url, true) . ";\n";
    return $out;
}

/* Saves text to a file. Returns an error message or '' on success.    */
function save_file($path, $content) {
    if (!is_writable($path) && !is_writable(dirname($path))) {
        return 'The file is not writable: ' . basename($path)
             . ' (check file permissions / chmod).';
    }
    $ok = @file_put_contents($path, $content, LOCK_EX);
    if ($ok === false) {
        return 'Could not write the file: ' . basename($path);
    }
    return '';
}

/* Reads the saved port of the built-in web server. */
function load_server_port() {
    $SERVER_PORT = 8090;
    if (is_file(__DIR__ . '/server-config.php')) {
        include __DIR__ . '/server-config.php';
    }
    $port = (int)$SERVER_PORT;
    return ($port >= 1 && $port <= 65535) ? $port : 8090;
}

/* Reads the login-bypass flag (true = page opens without any login). */
function load_login_bypass() {
    $AUTH_BYPASS = false;
    if (is_file(__DIR__ . '/php-auth-config.php')) {
        include __DIR__ . '/php-auth-config.php';
    }
    return !empty($AUTH_BYPASS);
}

/* Reads the saved access mode of the web UI: 'public' or 'local'. */
function load_server_access() {
    $SERVER_ACCESS = 'public';
    if (is_file(__DIR__ . '/server-config.php')) {
        include __DIR__ . '/server-config.php';
    }
    return $SERVER_ACCESS === 'local' ? 'local' : 'public';
}

/* Builds the printed PHP file for the SERVER settings. */
function render_server_php($port, $access) {
    $out  = "<?php\n";
    $out .= "/* Made with Open Code (AI) for the world */\n";
    $out .= "/* ============================================================================\n";
    $out .= "   SERVER SETTINGS (written by the settings page, \"Server\"/\"Access\" tab)\n";
    $out .= "   ============================================================================\n";
    $out .= "   The start-server.sh supervisor reads these values and restarts the\n";
    $out .= "   built-in web server when this file changes:\n";
    $out .= "     \$SERVER_PORT   - port of the built-in web server\n";
    $out .= "     \$SERVER_ACCESS - 'public' = all interfaces, 'local' = localhost only\n";
    $out .= "   ============================================================================ */\n\n";
    $out .= "\$SERVER_PORT = " . (int)$port . ";\n";
    $out .= "\$SERVER_ACCESS = " . ($access === 'local' ? "'local'" : "'public'") . ";\n";
    return $out;
}

/* Is this port free? The currently used port is always accepted. */
function port_is_available($port) {
    $current = isset($_SERVER['SERVER_PORT']) ? (int)$_SERVER['SERVER_PORT'] : 0;
    if ($port === $current) { return true; }

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_server('tcp://0.0.0.0:' . $port, $errno, $errstr);
    if ($socket === false) { return false; }
    fclose($socket);
    return true;
}

/* Can this PHP process bind ports below 1024? */
function settings_is_root() {
    if (function_exists('posix_geteuid')) {
        return posix_geteuid() === 0;
    }
    return null;
}

/* Address that opens this settings page on the new port. */
function settings_url_for_port($port) {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $hostname = $host;
    if (preg_match('/^\[(.+)\](?::\d+)?$/', $host, $m)) {
        $hostname = '[' . $m[1] . ']';
    } elseif (preg_match('/^([^:]+)(?::\d+)?$/', $host, $m)) {
        $hostname = $m[1];
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $portPart = '';
    if (($scheme === 'http' && $port !== 80) || ($scheme === 'https' && $port !== 443)) {
        $portPart = ':' . $port;
    }

    $path = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/';
    return $scheme . '://' . $hostname . $portPart . $path . '?tab=server&saved=1';
}

/* ------------------------------------------------------------------ */
/*  Handle POST (write the config files)                               */
/* ------------------------------------------------------------------ */

$msg = '';
$msgType = '';
$restartUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'save_devices') {
        /* Rebuild the device list from the form fields. The order of the
           rows already matches what the user sees (arrows + trash handled
           in the browser BEFORE the form is submitted). */
        $names = isset($_POST['device_name']) ? (array)$_POST['device_name'] : array();
        $macs  = isset($_POST['device_mac'])  ? (array)$_POST['device_mac']  : array();
        $ips   = isset($_POST['device_ip'])   ? (array)$_POST['device_ip']   : array();
        $modes = isset($_POST['device_mode']) ? (array)$_POST['device_mode'] : array();
        $urls  = isset($_POST['device_url'])  ? (array)$_POST['device_url']  : array();
        $shuts = isset($_POST['device_shutdown']) ? (array)$_POST['device_shutdown'] : array();
        $reboots = isset($_POST['device_reboot']) ? (array)$_POST['device_reboot'] : array();
        $users = isset($_POST['device_ssh_user']) ? (array)$_POST['device_ssh_user'] : array();
        $pws   = isset($_POST['device_ssh_pass']) ? (array)$_POST['device_ssh_pass'] : array();

        $devices = array();
        $count = max(count($names), count($macs), count($ips), count($urls));

        for ($n = 0; $n < $count; $n++) {
            $name = trim(isset($names[$n]) ? $names[$n] : '');
            $mac  = trim(isset($macs[$n])  ? $macs[$n]  : '');
            $ip   = trim(isset($ips[$n])   ? $ips[$n]   : '');
            /* Radio buttons: 'wol' or 'url' (only ONE can be chosen –
               the buttons are mutually exclusive). */
            $mode = isset($modes[$n]) && $modes[$n] === 'url' ? 'url' : 'wol';
            $url  = trim(isset($urls[$n]) ? $urls[$n] : '');
            $shut = isset($shuts[$n]) && $shuts[$n] !== '';
            $reboot = isset($reboots[$n]) && $reboots[$n] !== '';
            $u    = trim(isset($users[$n]) ? $users[$n] : '');
            $p    = isset($pws[$n]) ? $pws[$n] : '';

            /* Skip completely empty rows (a removed device). */
            if ($name === '' && $mac === '' && $ip === '' && $url === '') {
                continue;
            }

            /* Validation: a name is always mandatory. Besides that a
               WoL device needs MAC + IP, a URL device needs a web
               address (MAC/IP may stay empty there). */
            if ($name === '') {
                $msg = t('err.device_basic');
                $msgType = 'error';
                break;
            }
            if ($mode === 'url') {
                if ($url === '') {
                    $msg = t('err.device_url');
                    $msgType = 'error';
                    break;
                }
            } elseif ($mac === '' || $ip === '') {
                $msg = t('err.device_basic');
                $msgType = 'error';
                break;
            }

            /* Validation: if shutdown or reboot is on, SSH user + password are needed.
               (logical OR, not XOR – both options may be on at once.) */
            if (($shut || $reboot) && ($u === '' || $p === '')) {
                $msg = t('err.device_ssh');
                $msgType = 'error';
                break;
            }

            $devices[] = array(
                'name' => $name,
                'mac'  => $mac,
                'ip'   => $ip,
                /* WoL wins over the URL: a 'url' mode is only possible
                   with 'wol' OFF. */
                'can_wol' => $mode === 'wol',
                'start_via_url' => $mode === 'url',
                'url'  => $url,
                'shutdown_on_lan' => $shut,
                'reboot_on_lan'   => $reboot,
                'ssh_user' => $u,
                'ssh_pass' => $p,
            );
        }

        if ($msgType !== 'error') {
            $err = save_file(__DIR__ . '/device_config.php', render_devices_php($devices));
            if ($err !== '') {
                $msg = $err;
                $msgType = 'error';
            } else {
                $msg = t('msg.devices_saved');
                $msgType = 'ok';
            }
        }

    } elseif ($action === 'save_users') {
        $newNames = isset($_POST['user_name']) ? (array)$_POST['user_name'] : array();
        $newPws   = isset($_POST['user_pass']) ? (array)$_POST['user_pass'] : array();
        $newSett  = isset($_POST['user_settings']) ? (array)$_POST['user_settings'] : array();

        $users = array();
        $settingsUsers = array();
        $count = max(count($newNames), count($newPws));

        for ($n = 0; $n < $count; $n++) {
            $name = trim(isset($newNames[$n]) ? $newNames[$n] : '');
            $pass = isset($newPws[$n]) ? $newPws[$n] : '';

            /* Skip empty rows (a removed user). */
            if ($name === '' && $pass === '') {
                continue;
            }
            if ($name === '' || $pass === '') {
                $msg = t('err.user_basic');
                $msgType = 'error';
                break;
            }
            $users[$name] = $pass;

            /* Settings access: the checkbox holds the username. */
            if (in_array($name, $newSett, true)) {
                $settingsUsers[$name] = 1;
            }
        }

        /* There must always be at least ONE user. */
        if ($msgType !== 'error' && count($users) === 0) {
            $msg = t('err.one_user');
            $msgType = 'error';
        }

        if ($msgType !== 'error') {
            /* If only ONE user remains, it must always keep the settings
               access – otherwise nobody could manage the page anymore. */
            if (count($users) === 1) {
                $onlyName = array_keys($users);
                $settingsUsers[$onlyName[0]] = 1;
            }

            $err = save_file(__DIR__ . '/php-auth-config.php', render_users_php($users, $settingsUsers, load_login_bypass()));
            if ($err !== '') {
                $msg = $err;
                $msgType = 'error';
            } else {
                $msg = t('msg.users_saved');
                $msgType = 'ok';
            }
        }

    } elseif ($action === 'save_translation') {
        $engine = isset($_POST['translation_engine']) ? $_POST['translation_engine'] : '';
        if (!in_array($engine, array('auto', 'none', 'mymemory', 'libretranslate', 'google'), true)) {
            $engine = 'auto';
        }

        $url = isset($_POST['libretranslate_url']) ? trim($_POST['libretranslate_url']) : '';

        /* "Only LibreTranslate" needs a server address. If it is empty,
           the current server (this page) with port 5000 is used. */
        if ($engine === 'libretranslate' && $url === '') {
            $url = i18n_default_lt_url();
        }
        /* Add the missing "http://" so the address always works. */
        if ($url !== '' && stripos($url, '://') === false) {
            $url = 'http://' . $url;
        }

        /* Invalidate the LibreTranslate availability check (session cache). */
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        unset($_SESSION['i18n_lt_ok']);

        $err = save_file(__DIR__ . '/translation-config.php', render_translation_php($engine, $url));
        if ($err !== '') {
            $msg = $err;
            $msgType = 'error';
        } else {
            /* The engine config is cached per request. Reload it NOW so the
               page below immediately shows the freshly saved engine. */
            i18n_translation_config(true);
            $msg = t('msg.translation_saved');
            $msgType = 'ok';
        }

    } elseif ($action === 'save_server') {
        $rawPort = isset($_POST['server_port']) ? trim($_POST['server_port']) : '';
        $newPort = preg_match('/^\d{1,5}$/', $rawPort) ? (int)$rawPort : 0;
        $currentPort = load_server_port();
        $error = '';

        if ($newPort < 1 || $newPort > 65535) {
            $error = t('err.port.range');
        } elseif ($newPort !== $currentPort && !port_is_available($newPort)) {
            $error = t('err.port.used');
        } elseif ($newPort !== $currentPort && $newPort < 1024 && settings_is_root() === false) {
            $error = t('err.port.root');
        }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } elseif ($newPort === $currentPort) {
            $msg = t('msg.server_unchanged');
            $msgType = 'ok';
        } else {
            $err = save_file(__DIR__ . '/server-config.php', render_server_php($newPort, load_server_access()));
            if ($err !== '') {
                $msg = $err;
                $msgType = 'error';
            } else {
                $restartUrl = settings_url_for_port($newPort);
                $msg = t('msg.server_saved');
                $msgType = 'ok';

                /* The supervisor in start-server.sh watches this file and
                    restarts the PHP server. Write it after the response was
                    sent. */
                $restartFile = dirname(__DIR__, 2) . '/data/restart-request';
                register_shutdown_function(function () use ($restartFile) {
                    $dir = dirname($restartFile);
                    if (!is_dir($dir)) { @mkdir($dir, 0770, true); }
                    @file_put_contents($restartFile, (string)time(), LOCK_EX);
                });
            }
        }

    } elseif ($action === 'save_access') {
        $newAccess = isset($_POST['access_mode']) && $_POST['access_mode'] === 'local'
            ? 'local' : 'public';
        $currentAccess = load_server_access();
        /* Login bypass belongs to this form as well (radios "Login
           shown / bypassed"). Users + settings-users stay as they are. */
        $newBypass = isset($_POST['login_mode']) && $_POST['login_mode'] === 'bypass';
        $currentBypass = load_login_bypass();

        $error = '';
        $errorFile = '';

        if ($newAccess !== $currentAccess) {
            $err = save_file(__DIR__ . '/server-config.php',
                             render_server_php(load_server_port(), $newAccess));
            if ($err !== '') { $error = $err; $errorFile = 'server-config'; }
        }

        if ($error === '' && $newBypass !== $currentBypass) {
            $err = save_file(__DIR__ . '/php-auth-config.php',
                render_users_php(load_users(), load_settings_users(), $newBypass));
            if ($err !== '') { $error = $err; $errorFile = 'php-auth-config'; }
        }

        if ($error !== '') {
            $msg = $error;
            $msgType = 'error';
        } elseif ($newAccess === $currentAccess && $newBypass === $currentBypass) {
            $msg = t('msg.access_unchanged');
            $msgType = 'ok';
        } else {
            $msg = t('msg.access_saved');
            $msgType = 'ok';

            /* The supervisor rebinds the built-in web server to
               127.0.0.1 (local) or 0.0.0.0 (public) when the ACCESS mode
               changed. Under Apache the access guard in
               scripts/access-guard.php enforces the setting instead. */
            if ($newAccess !== $currentAccess) {
                $restartFile = dirname(__DIR__, 2) . '/data/restart-request';
                register_shutdown_function(function () use ($restartFile) {
                    $dir = dirname($restartFile);
                    if (!is_dir($dir)) { @mkdir($dir, 0770, true); }
                    @file_put_contents($restartFile, (string)time(), LOCK_EX);
                });
            }
        }
    }
}

/* ------------------------------------------------------------------ */
/*  Load the current values for display                                */
/* ------------------------------------------------------------------ */

$devices = load_devices();
$users   = load_users();
$settingsUsers = load_settings_users();
$userCount = count($users);
$serverPort = load_server_port();
$serverAccess = load_server_access();
$serverIsRoot = settings_is_root();

/* Current translation engine settings (for the "Translation engine" tab). */
$trCfg    = i18n_translation_config();
$trEngine = $trCfg['engine'];
$trUrl    = $trCfg['url'];

/* Status of the translation engine for the status bar above the URL field:
   which service is used right now (or the error state). */
$trStatus   = i18n_service_status();
$trServices = array(
    'libretranslate' => t('tr.service.libre'),
    'mymemory'       => t('tr.service.mymemory'),
    'google'         => t('tr.service.google'),
);
/* Reachability of each single service (session-cached) - the JavaScript
   uses it to update the status bar live when another radio is chosen. */
$trReach = array();
foreach (array('libretranslate', 'mymemory', 'google') as $svc) {
    $trReach[$svc] = i18n_service_reachable($svc);
}

$tab = isset($_GET['tab']) ? $_GET['tab'] : '';
if (!in_array($tab, array('devices', 'users', 'server', 'access', 'translation'), true)) { $tab = 'devices'; }

/* Translated texts for the JavaScript part (dynamic rows + modals). */
$js_i18n = array(
    'fieldName'         => t('field.name'),
    'fieldMac'          => t('field.mac'),
    'fieldIp'           => t('field.ip'),
    'fieldShutdown'     => t('field.shutdown'),
    'fieldReboot'       => t('field.reboot'),
    'fieldWol'          => t('field.wol'),
    'fieldUrl'          => t('field.url'),
    'fieldUrlValue'     => t('field.url_value'),
    'fieldSshUser'      => t('field.ssh_user'),
    'fieldSshPass'      => t('field.ssh_pass'),
    'fieldUsername'     => t('field.username'),
    'fieldPassword'     => t('field.password'),
    'fieldSettingsAccess' => t('field.settings_access'),
    'hintLastUser'        => t('hint.last_user'),
    'hintDeviceRequired'=> t('hint.device_required'),
    'hintDeviceSsh'     => t('hint.device_ssh'),
    'hintDeviceUrl'     => t('hint.device_url'),
    'hintUserRequired'  => t('hint.user_required'),
    'btnAdd'            => t('btn.add'),
    'btnCancel'         => t('btn.cancel'),
    'modalDeviceTitle'  => t('modal.device.title'),
    'modalUserTitle'    => t('modal.user.title'),
    'newDevice'         => t('fallback.new_device'),
    'newUser'           => t('fallback.new_user'),
    'tooltipMoveUp'     => t('tooltip.move_up'),
    'tooltipMoveDown'   => t('tooltip.move_down'),
    'tooltipDelete'     => t('tooltip.delete'),
    'trStatusNone'      => t('tr.status.none'),
    'trStatusError'     => t('tr.status.error'),
    'trStatusAuto'      => t('tr.status.auto'),
    'trStatusReachable' => t('tr.status.reachable'),
    'trReach'           => $trReach,
    'trServices'        => $trServices,
    'restartUrl'        => $restartUrl,
);
?>
<!DOCTYPE html>
<html lang="<?php echo i18n_html_lang(); ?>">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('page.settings.title'); ?></title>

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
  <link rel="shortcut icon" href="../../systemdata/images/Favicon/favicon.ico">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon.png" sizes="32x32">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon128.png" sizes="128x128">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon192.png" sizes="192x192">
  <link rel="apple-touch-icon" sizes="180x180" href="../../systemdata/images/Favicon/apple-touch-icon.png">
  <meta name="msapplication-TileColor" content="#000000">
  <meta name="msapplication-TileImage" content="../../systemdata/images/Favicon/mstile-144x144.png">
  <meta name="msapplication-square150x150logo" content="../../systemdata/images/Favicon/mstile-150x150.png">
  <meta name="theme-color" content="#000000">
  <meta name="msapplication-navbutton-color" content="#000000">
  <meta name="mobile-web-app-capable" content="yes">

  <!-- CSS stuff -->
  <link rel="stylesheet" href="../../systemdata/css/base.layout.css?v=23" type="text/css" media="all" />
  <!-- Settings page styles live in systemdata/css/settings.css (see base.layout.css import) -->
</head>
<body class="no-js tmpl-index html-default layout-1col_3 lang-en page-settings">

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

  <!-- Header: centered title, back + logout left, gear + theme switch right. -->
  <header class="page-header status-header">
    <div class="header-left">
      <a href="../" class="logout-btn back-btn" title="<?php echo t('header.back'); ?>">&larr; <?php echo t('header.back'); ?></a>
      <a href="../scripts/logout.php" class="logout-btn" title="<?php echo t('header.logout'); ?>">&larr; <?php echo t('header.logout'); ?></a>
    </div>
    <h1 class="page-title status-title"><?php echo t('page.settings.title'); ?></h1>
    <div class="header-actions">
      <a href="index.php" class="theme-toggle settings-btn" aria-label="<?php echo t('header.settings.title'); ?>" title="<?php echo t('header.settings.title'); ?>">
        <img class="theme-icon" src="../../systemdata/images/Buttons_etc/gear.svg" alt="" />
      </a>
      <button type="button" id="theme-toggle" class="theme-toggle" aria-label="<?php echo t('header.theme'); ?>">
        <img class="theme-icon theme-moon" src="../../systemdata/images/Buttons_etc/moon.svg" alt="" />
        <img class="theme-icon theme-sun"  src="../../systemdata/images/Buttons_etc/sun.svg"  alt="" />
      </button>
    </div>
  </header>

  <div class="item-page settings-page">

    <?php if ($msg !== '') { ?>
      <div class="notice <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php } ?>

    <?php if ($restartUrl !== '') { ?>
      <div class="notice ok">
        <a href="<?php echo htmlspecialchars($restartUrl, ENT_QUOTES, 'UTF-8'); ?>"><?php echo t('server.open_new'); ?></a>
      </div>
    <?php } ?>

    <!-- Tabs -->
    <div class="sett-tabs">
      <button type="button" class="sett-tab js-tab <?php echo $tab === 'devices' ? 'is-active' : ''; ?>" data-tab="devices"><?php echo t('sett.tab.devices'); ?></button>
      <button type="button" class="sett-tab js-tab <?php echo $tab === 'users' ? 'is-active' : ''; ?>" data-tab="users"><?php echo t('sett.tab.users'); ?></button>
      <button type="button" class="sett-tab js-tab <?php echo $tab === 'server' ? 'is-active' : ''; ?>" data-tab="server"><?php echo t('sett.tab.server'); ?></button>
      <button type="button" class="sett-tab js-tab <?php echo $tab === 'access' ? 'is-active' : ''; ?>" data-tab="access"><?php echo t('sett.tab.access'); ?></button>
      <button type="button" class="sett-tab js-tab <?php echo $tab === 'translation' ? 'is-active' : ''; ?>" data-tab="translation"><?php echo t('sett.tab.translation'); ?></button>
    </div>

    <!-- ==============================================================
         TAB: DEVICES
         ============================================================== -->
    <div class="sett-panel <?php echo $tab === 'devices' ? 'is-active' : ''; ?>" id="panel-devices">

      <form method="post" action="index.php" id="devices-form">
        <input type="hidden" name="action" value="save_devices" />
        <div class="sett-list" id="devices-list">

          <?php
          $rowN = 0;
          foreach ($devices as $id => $d) {
            $name = isset($d['name']) ? $d['name'] : ('Device ' . $id);
            $mac  = isset($d['mac'])  ? $d['mac']  : '';
            $ip   = isset($d['ip'])   ? $d['ip']   : '';
            $shut = !empty($d['shutdown_on_lan']);
            $reboot = !empty($d['reboot_on_lan']);
            $u    = isset($d['ssh_user']) ? $d['ssh_user'] : '';
            $p    = isset($d['ssh_pass']) ? $d['ssh_pass'] : '';
            /* Start mode: WoL (default) or start via Web-UI/URL. */
            $canWol = !array_key_exists('can_wol', $d) ? true : !empty($d['can_wol']);
            $viaUrl = !empty($d['start_via_url']);
            $url    = isset($d['url']) ? $d['url'] : '';
            $idx  = $id; /* displayed index */
          ?>
          <div class="sett-row" data-row="device">
            <div class="sett-row-head">
              <span class="chevron">&#9654;</span>
              <span class="row-title"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="row-actions">
                <button type="button" class="icon-btn js-move-up" title="<?php echo t('tooltip.move_up'); ?>">&uarr;</button>
                <button type="button" class="icon-btn js-move-down" title="<?php echo t('tooltip.move_down'); ?>">&darr;</button>
                <button type="button" class="icon-btn danger js-delete" title="<?php echo t('tooltip.delete'); ?>"><img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" /></button>
              </span>
            </div>
            <div class="sett-row-body">
              <div class="field">
                <label><?php echo t('field.name'); ?></label>
                <input type="text" name="device_name[<?php echo $rowN; ?>]" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" />
              </div>
              <div class="field-choice js-mode-choice">
                <label class="field-check">
                  <input type="radio" name="device_mode[<?php echo $rowN; ?>]" value="wol" class="js-mode-wol" <?php echo $viaUrl ? '' : 'checked'; ?> />
                  <?php echo t('field.wol'); ?>
                </label>
                <label class="field-check">
                  <input type="radio" name="device_mode[<?php echo $rowN; ?>]" value="url" class="js-mode-url" <?php echo $viaUrl ? 'checked' : ''; ?> />
                  <?php echo t('field.url'); ?>
                </label>
                <p class="field-hint"><?php echo t('hint.device_mode'); ?></p>
              </div>
              <div class="field-grid js-wol-fields">
                <div class="field">
                  <label><?php echo t('field.mac'); ?></label>
                  <input type="text" name="device_mac[<?php echo $rowN; ?>]" value="<?php echo htmlspecialchars($mac, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
                <div class="field">
                  <label><?php echo t('field.ip'); ?></label>
                  <input type="text" name="device_ip[<?php echo $rowN; ?>]" value="<?php echo htmlspecialchars($ip, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
              </div>
              <div class="field js-url-field" <?php echo $viaUrl ? '' : 'hidden'; ?>>
                <label><?php echo t('field.url_value'); ?></label>
                <input type="text" name="device_url[<?php echo $rowN; ?>]" value="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://…" />
              </div>
              <label class="field-check">
                <input type="checkbox" name="device_shutdown[<?php echo $rowN; ?>]" value="1" <?php echo $shut ? 'checked' : ''; ?> />
                <?php echo t('field.shutdown'); ?>
              </label>
              <label class="field-check">
                <input type="checkbox" name="device_reboot[<?php echo $rowN; ?>]" value="1" <?php echo $reboot ? 'checked' : ''; ?> />
                <?php echo t('field.reboot'); ?>
              </label>
              <div class="field-grid js-ssh-fields" <?php echo ($shut || $reboot) ? '' : 'hidden'; ?>>
                <div class="field">
                  <label><?php echo t('field.ssh_user'); ?></label>
                  <input type="text" name="device_ssh_user[<?php echo $rowN; ?>]" value="<?php echo htmlspecialchars($u, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
                <div class="field">
                  <label><?php echo t('field.ssh_pass'); ?></label>
                  <input type="password" name="device_ssh_pass[<?php echo $rowN; ?>]" value="<?php echo htmlspecialchars($p, ENT_QUOTES, 'UTF-8'); ?>" />
                </div>
              </div>
            </div>
          </div>
          <?php $rowN++; } ?>

        </div>

        <!-- "+" blank row -> opens the add-device modal -->
        <button type="button" class="add-row js-add-device">+</button>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.devices'); ?>" />
        </div>
      </form>

    </div>

    <!-- ==============================================================
         TAB: USERS
         ============================================================== -->
    <div class="sett-panel <?php echo $tab === 'users' ? 'is-active' : ''; ?>" id="panel-users">

      <form method="post" action="index.php" id="users-form">
        <input type="hidden" name="action" value="save_users" />
        <div class="sett-list" id="users-list">

          <?php foreach ($users as $name => $pass) { ?>
          <?php
          $isSingleUser = ($userCount === 1);
          $accAttrs = '';
          if ($isSingleUser || isset($settingsUsers[$name])) { $accAttrs .= 'checked '; }
          if ($isSingleUser) { $accAttrs .= 'disabled '; }
          ?>
          <div class="sett-row" data-row="user">
            <div class="sett-row-head">
              <span class="chevron">&#9654;</span>
              <span class="row-title"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="row-actions">
                <?php if ($userCount > 1) { ?>
                  <button type="button" class="icon-btn danger js-delete" title="<?php echo t('tooltip.delete'); ?>"><img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" /></button>
                <?php } ?>
              </span>
            </div>
            <div class="sett-row-body">
              <div class="field">
                <label><?php echo t('field.username'); ?></label>
                <input type="text" name="user_name[]" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" />
              </div>
              <div class="field">
                <label><?php echo t('field.password'); ?></label>
                <input type="password" name="user_pass[]" value="<?php echo htmlspecialchars($pass, ENT_QUOTES, 'UTF-8'); ?>" />
              </div>
              <div class="field">
                <label class="field-check">
                  <input type="checkbox" name="user_settings[]" value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" <?php echo trim($accAttrs); ?> />
                  <?php echo t('field.settings_access'); ?>
                </label>
                <?php if ($isSingleUser) { ?>
                <p class="field-hint"><?php echo t('hint.last_user'); ?></p>
                <?php } ?>
              </div>
            </div>
          </div>
          <?php } ?>

        </div>

        <button type="button" class="add-row js-add-user">+</button>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.users'); ?>" />
        </div>
      </form>

    </div>

    <!-- ==============================================================
         TAB: SERVER (own web server port)
         ============================================================== -->
    <div class="sett-panel <?php echo $tab === 'server' ? 'is-active' : ''; ?>" id="panel-server">

      <form method="post" action="index.php?tab=server" id="server-form">
        <input type="hidden" name="action" value="save_server" />

        <div class="sett-list">
          <div class="sett-row">
            <div class="sett-row-body">
              <div class="sett-subtitle-row">
                <label class="sett-subtitle" for="server-port"><?php echo t('server.port'); ?></label>
              </div>
              <p class="sett-hint"><?php echo t('server.port.desc'); ?></p>
              <div class="field">
                <label for="server-port"><?php echo t('server.port'); ?></label>
                <input type="number" id="server-port" name="server_port" min="1" max="65535" value="<?php echo (int)$serverPort; ?>" />
              </div>
              <p class="sett-hint"><?php echo t('server.port.restart'); ?></p>
              <p class="sett-hint">
                <?php echo t('server.port.admin'); ?>:
                <?php
                if ($serverIsRoot === true) {
                    echo t('server.root.yes');
                } elseif ($serverIsRoot === false) {
                    echo t('server.root.no');
                } else {
                    echo t('server.root.unknown');
                }
                ?>
              </p>
            </div>
          </div>
        </div>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.server'); ?>" />
        </div>
      </form>

    </div>

    <!-- ==============================================================
         TAB: ACCESS (public network vs. local only)
         ============================================================== -->
    <div class="sett-panel <?php echo $tab === 'access' ? 'is-active' : ''; ?>" id="panel-access">

      <form method="post" action="index.php?tab=access" id="access-form">
        <input type="hidden" name="action" value="save_access" />

        <div class="sett-list">
          <div class="sett-row">
            <div class="sett-row-body">
              <div class="sett-subtitle-row">
                <label class="sett-subtitle"><?php echo t('access.title'); ?></label>
              </div>
              <p class="sett-hint"><?php echo t('access.intro'); ?></p>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="access_mode" value="public" <?php echo $serverAccess === 'public' ? 'checked' : ''; ?> />
                  <?php echo t('access.public.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('access.public.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="access_mode" value="local" <?php echo $serverAccess === 'local' ? 'checked' : ''; ?> />
                  <?php echo t('access.local.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('access.local.desc'); ?></span>
              </label>

              <p class="sett-hint"><?php echo t('access.restart.note'); ?></p>

              <!-- LOGIN SHOWN / BYPASSED: with bypass the whole page
                   (dashboard + settings) opens without any login. -->
              <div class="sett-subtitle-row" style="margin-top:.8rem">
                <label class="sett-subtitle"><?php echo t('login.mode.title'); ?></label>
              </div>
              <label class="tr-radio">
                <span>
                  <input type="radio" name="login_mode" value="login" <?php echo !load_login_bypass() ? 'checked' : ''; ?> />
                  <?php echo t('login.mode.shown'); ?>
                </span>
                <span class="tr-desc"><?php echo t('login.mode.shown.desc'); ?></span>
              </label>
              <label class="tr-radio">
                <span>
                  <input type="radio" name="login_mode" value="bypass" <?php echo load_login_bypass() ? 'checked' : ''; ?> />
                  <?php echo t('login.mode.bypass'); ?>
                </span>
                <span class="tr-desc"><?php echo t('login.mode.bypass.desc'); ?></span>
              </label>
              <p class="sett-hint"><?php echo t('login.mode.note'); ?></p>

              <!-- Web-app hint (standard wording): how to use the UI as a
                   web app, locally and from a remote client via SSH. -->
              <details class="sett-details">
                <summary><?php echo t('access.webapp.summary'); ?></summary>
                <details class="sett-details-inner">
                  <summary><?php echo t('access.webapp.local.summary'); ?></summary>
                  <ol class="sett-ol">
                    <li><?php echo t('access.webapp.local.step1', array('%port%' => (string)$serverPort)); ?></li>
                    <li><?php echo t('access.webapp.local.step2'); ?></li>
                    <li><?php echo t('access.webapp.local.step3'); ?></li>
                  </ol>
                </details>
                <details class="sett-details-inner">
                  <summary><?php echo t('access.webapp.remote.summary'); ?></summary>
                  <ol class="sett-ol">
                    <li><?php echo t('access.webapp.remote.step1', array('%port%' => (string)$serverPort)); ?></li>
                    <li><?php echo t('access.webapp.remote.step2', array('%port%' => (string)$serverPort)); ?></li>
                  </ol>
                </details>
              </details>
            </div>
          </div>
        </div>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.access'); ?>" />
        </div>
      </form>

    </div>

    <!-- ==============================================================
         TAB: TRANSLATION ENGINE
         ============================================================== -->
    <div class="sett-panel <?php echo $tab === 'translation' ? 'is-active' : ''; ?>" id="panel-translation">

      <form method="post" action="index.php?tab=translation" id="translation-form">
        <input type="hidden" name="action" value="save_translation" />

        <div class="sett-list">

          <div class="sett-row">
            <div class="sett-row-body">

              <!-- The help "?" next to the section heading -->
              <div class="sett-subtitle-row">
                <label class="sett-subtitle"><?php echo t('sett.tab.translation'); ?></label>
                <span class="tr-help" tabindex="0" role="button" aria-label="<?php echo t('tr.help.title'); ?>">
                  ?
                  <span class="tr-tip">
                    <strong><?php echo t('tr.help.title'); ?></strong>
                    <table>
                      <tr>
                        <th></th>
                        <th>LibreTranslate</th>
                        <th>MyMemory</th>
                        <th>Google Cloud Translate</th>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.operation'); ?></td>
                        <td><?php echo t('tr.help.operation.libre'); ?></td>
                        <td><?php echo t('tr.help.operation.mymemory'); ?></td>
                        <td><?php echo t('tr.help.operation.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.limit'); ?></td>
                        <td><?php echo t('tr.help.limit.libre'); ?></td>
                        <td><?php echo t('tr.help.limit.mymemory'); ?></td>
                        <td><?php echo t('tr.help.limit.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.privacy'); ?></td>
                        <td><?php echo t('tr.help.privacy.libre'); ?></td>
                        <td><?php echo t('tr.help.privacy.mymemory'); ?></td>
                        <td><?php echo t('tr.help.privacy.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.quality'); ?></td>
                        <td><?php echo t('tr.help.quality.libre'); ?></td>
                        <td><?php echo t('tr.help.quality.mymemory'); ?></td>
                        <td><?php echo t('tr.help.quality.google'); ?></td>
                      </tr>
                      <tr>
                        <td><?php echo t('tr.help.languages'); ?></td>
                        <td><?php echo t('tr.help.languages.libre'); ?></td>
                        <td><?php echo t('tr.help.languages.mymemory'); ?></td>
                        <td><?php echo t('tr.help.languages.google'); ?></td>
                      </tr>
                    </table>
                    <div class="tr-note"><?php echo t('tr.help.none.note'); ?></div>
                  </span>
                </span>
              </div>

              <!-- Service status bar: shows which service is in use, or an
                   error when no service is reachable (the page then falls
                   back to English – same as "No Translation"). -->
              <div class="tr-status <?php
                echo $trStatus['error'] ? 'is-error' : ($trStatus['mode'] === 'none' ? 'is-none' : 'is-ok');
              ?>" id="tr-status-bar">
                <?php
                if ($trStatus['mode'] === 'none') {
                    echo htmlspecialchars(t('tr.status.none'), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['error']) {
                    echo htmlspecialchars(t('tr.status.error'), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['mode'] === 'auto' && $trStatus['service']) {
                    echo htmlspecialchars(t('tr.status.auto', array('%service%' => $trServices[$trStatus['service']])), ENT_QUOTES, 'UTF-8');
                } elseif ($trStatus['service']) {
                    echo htmlspecialchars(t('tr.status.reachable', array('%service%' => $trServices[$trStatus['service']])), ENT_QUOTES, 'UTF-8');
                }
                ?>
              </div>

              <!-- LibreTranslate address – relevant for "Automatic" and
                   "Only LibreTranslate" (both may use the own server). -->
              <div class="tr-field tr-url-wrap" <?php echo ($trEngine === 'libretranslate' || $trEngine === 'auto') ? '' : 'hidden'; ?>>
                <label for="libretranslate-url"><?php echo t('tr.url.label'); ?></label>
                <?php
                $fieldUrl = $trUrl !== '' ? $trUrl : i18n_default_lt_url();
                ?>
                <input type="text" id="libretranslate-url" name="libretranslate_url"
                       value="<?php echo htmlspecialchars($fieldUrl, ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="<?php echo htmlspecialchars(i18n_default_lt_url(), ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" />
              </div>

              <div class="field field-gap">
                <label><?php echo t('tr.choose'); ?></label>
              </div>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="auto" <?php echo $trEngine === 'auto' ? 'checked' : ''; ?> />
                  <?php echo t('tr.auto.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.auto.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="libretranslate" <?php echo $trEngine === 'libretranslate' ? 'checked' : ''; ?> />
                  <?php echo t('tr.libretranslate.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.libretranslate.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="mymemory" <?php echo $trEngine === 'mymemory' ? 'checked' : ''; ?> />
                  <?php echo t('tr.mymemory.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.mymemory.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="google" <?php echo $trEngine === 'google' ? 'checked' : ''; ?> />
                  <?php echo t('tr.google.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.google.desc'); ?></span>
              </label>

              <label class="tr-radio">
                <span>
                  <input type="radio" name="translation_engine" value="none" <?php echo $trEngine === 'none' ? 'checked' : ''; ?> />
                  <?php echo t('tr.none.label'); ?>
                </span>
                <span class="tr-desc"><?php echo t('tr.none.desc'); ?></span>
              </label>

            </div>
          </div>

        </div>

        <div class="save-bar">
          <input type="submit" value="<?php echo t('btn.save.translation'); ?>" />
        </div>
      </form>

    </div>

  </div>

  <!-- Footer -->
  <footer class="page-footer">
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

  <!-- Modal: add a new device -->
  <div class="modal-overlay" id="modal-device" hidden>
    <div class="modal-box">
      <h2 class="modal-title"><?php echo t('modal.device.title'); ?></h2>
      <div class="modal-text">
        <div class="field field-gap">
          <label><?php echo t('field.name'); ?></label>
          <input type="text" id="m-dev-name" />
        </div>
        <div class="field-choice js-mode-choice">
          <label class="field-check">
            <input type="radio" name="m-dev-mode" value="wol" id="m-dev-mode-wol" checked />
            <?php echo t('field.wol'); ?>
          </label>
          <label class="field-check">
            <input type="radio" name="m-dev-mode" value="url" id="m-dev-mode-url" />
            <?php echo t('field.url'); ?>
          </label>
          <p class="field-hint"><?php echo t('hint.device_mode'); ?></p>
        </div>
        <div id="m-dev-wol-fields">
          <div class="field">
            <label><?php echo t('field.ip'); ?></label>
            <input type="text" id="m-dev-ip" placeholder="192.168.1.100" />
          </div>
          <div class="field">
            <label><?php echo t('field.mac'); ?></label>
            <input type="text" id="m-dev-mac" placeholder="AA:BB:CC:DD:EE:FF" />
          </div>
        </div>
        <div class="field" id="m-dev-url-field" hidden>
          <label><?php echo t('field.url_value'); ?></label>
          <input type="text" id="m-dev-url" placeholder="https://…" />
        </div>
        <label class="field-check">
          <input type="checkbox" id="m-dev-shutdown" />
          <?php echo t('field.shutdown'); ?>
        </label>
        <label class="field-check">
          <input type="checkbox" id="m-dev-reboot" />
          <?php echo t('field.reboot'); ?>
        </label>
        <div class="field-grid js-ssh-fields" id="m-dev-ssh-fields" hidden>
          <div class="field">
            <label><?php echo t('field.ssh_user'); ?></label>
            <input type="text" id="m-dev-ssh-user" />
          </div>
          <div class="field">
            <label><?php echo t('field.ssh_pass'); ?></label>
            <input type="password" id="m-dev-ssh-pass" />
          </div>
        </div>
        <p class="field-hint warn" id="m-dev-hint"></p>
      </div>
      <div class="modal-actions">
        <input type="button" id="m-dev-ok" value="<?php echo t('btn.add'); ?>" />
        <input type="button" id="m-dev-cancel" value="<?php echo t('btn.cancel'); ?>" />
      </div>
    </div>
  </div>

  <!-- Modal: add a new user -->
  <div class="modal-overlay" id="modal-user" hidden>
    <div class="modal-box">
      <h2 class="modal-title"><?php echo t('modal.user.title'); ?></h2>
      <div class="modal-text">
        <div class="field field-gap">
          <label><?php echo t('field.username'); ?></label>
          <input type="text" id="m-user-name" />
        </div>
        <div class="field">
          <label><?php echo t('field.password'); ?></label>
          <input type="password" id="m-user-pass" />
        </div>
        <div class="field field-gap-top">
          <label class="field-check">
            <input type="checkbox" id="m-user-settings" />
            <?php echo t('field.settings_access'); ?>
          </label>
        </div>
        <p class="field-hint warn" id="m-user-hint"></p>
      </div>
      <div class="modal-actions">
        <input type="button" id="m-user-ok" value="<?php echo t('btn.add'); ?>" />
        <input type="button" id="m-user-cancel" value="<?php echo t('btn.cancel'); ?>" />
      </div>
    </div>
  </div>

  <!-- Theme switch -->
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

  <!-- Settings UI: tabs, expand rows, move, delete, add -->
  <script type="text/javascript">
    (function(){
      var $ = function(s, r){ return (r || document).querySelector(s); };
      var $$ = function(s, r){ return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

      /* Translated texts for the JavaScript part (provided by PHP). */
      var I18N = <?php echo json_encode($js_i18n); ?>;

      /* ----- Tabs ----- */
      var tabBtns = $$('.js-tab');
      tabBtns.forEach(function(btn){
        btn.addEventListener('click', function(){
          var t = btn.getAttribute('data-tab');
          tabBtns.forEach(function(b){ b.classList.remove('is-active'); });
          btn.classList.add('is-active');
          $$('.sett-panel').forEach(function(p){ p.classList.remove('is-active'); });
          var panel = document.getElementById('panel-' + t);
          if (panel) { panel.classList.add('is-active'); }
        });
      });

      /* ----- Move a row up / down (in the same list) ----- */
      function bindMove(row){
        var up = $('.js-move-up', row);
        var dn = $('.js-move-down', row);
        var list = row.parentNode;
        if (!list) { return; }
        if (up) up.addEventListener('click', function(){
          var prev = row.previousElementSibling;
          if (prev) { list.insertBefore(row, prev); syncRowNames(); }
        });
        if (dn) dn.addEventListener('click', function(){
          var next = row.nextElementSibling;
          if (next) { list.insertBefore(next, row); syncRowNames(); }
        });
      }

      /* ----- Delete a row (removes it from the form) ----- */
      function bindDelete(row){
        var del = $('.js-delete', row);
        if (del) del.addEventListener('click', function(){
          row.parentNode.removeChild(row);
          syncRowNames();
          /* After a user row is removed, re-evaluate the trash buttons. */
          if (typeof ensureUserTrash === 'function') {
            setTimeout(ensureUserTrash, 0);
          }
        });
      }

      /* ----- WoL / URL selection: only ONE of the two may be active -----
         Choosing "Start via web UI / URL" shows the web address field
         in ADDITION to the MAC + IP fields (which are always shown).
         Idempotent: can run again on already-wired rows. */
      function bindModeToggle(row){
        var wol = $('.js-mode-wol', row);
        var ur  = $('.js-mode-url', row);
        var urlField  = $('.js-url-field', row);
        if (!wol || !ur || !urlField) { return; }
        function refresh(){
          var isUrl = ur.checked;
          urlField.hidden  = !isUrl;
        }
        wol.addEventListener('change', refresh);
        ur.addEventListener('change', refresh);
        refresh();
      }

      /* ----- SSH fields only matter when shutdown OR reboot is on -----
         Toggling either checkbox shows/hides the SSH user + password
         fields live (a device without shutdown/reboot needs no SSH).
         Idempotent: can run again on already-wired rows. On user rows
         (no shutdown/reboot checkboxes) it simply does nothing. */
      function bindSshToggle(row){
        var shut = row.querySelector('input[name^="device_shutdown"]');
        var rebo = row.querySelector('input[name^="device_reboot"]');
        var ssh  = row.querySelector('.js-ssh-fields');
        if (!ssh || (!shut && !rebo)) { return; }
        function refresh(){
          ssh.hidden = !(shut.checked || rebo.checked);
        }
        shut.addEventListener('change', refresh);
        rebo.addEventListener('change', refresh);
        refresh();
      }

      /* ----- Per-row field names must be UNIQUE and position-based -----
         Two problems solved in one go:
         1. Radio groups: all rows share the fieldset name "device_mode".
            With the same name for every row, checking "URL" in one row
            would uncheck the row in front of it. So every row's radios
            get the row's CURRENT position (both get the same per-row
            name -> the group stays exclusive per row).
         2. Checkbox arrays: with a common name "device_shutdown[]" for
            every row, the browser only numbers the CHECKED boxes (the
            first checked box gets index 0) while the text fields
            (name[]/mac[]/ip[]/ssh_user[]/ssh_pass[]) are numbered across
            ALL rows. On save, shutdown/reboot would be assigned to the
            WRONG (earlier) row and the SSH check would fail with
            "SSH user and password are required". So ALL per-row fields
            are renamed to "name[sameindex]" – the browser then submits
            them at the SAME position like the text fields.
         After moving/deleting/adding a row this must run again. */
      function syncRowNames(){
        $$('#devices-list .sett-row').forEach(function(row, i){
          var fields = row.querySelectorAll('input, select, textarea');
          for (var j = 0; j < fields.length; j++) {
            var f = fields[j];
            if (f.name && /^device_[a-z_]+\[\d*\]$/.test(f.name)) {
              f.name = f.name.replace(/\[\d*\]$/, '[' + i + ']');
            }
          }
        });
      }

      /* ----- Build a device row (filled from the add modal) ----- */
      function buildDeviceRow(v){
        v = v || {};
        var row = document.createElement('div');
        row.className = 'sett-row';
        row.setAttribute('data-row', 'device');
        row.innerHTML =
          '<div class="sett-row-head">' +
            '<span class="chevron">&#9654;</span>' +
            '<span class="row-title"></span>' +
            '<span class="row-actions">' +
              '<button type="button" class="icon-btn js-move-up" title="' + I18N.tooltipMoveUp + '">&uarr;</button>' +
              '<button type="button" class="icon-btn js-move-down" title="' + I18N.tooltipMoveDown + '">&darr;</button>' +
              '<button type="button" class="icon-btn danger js-delete" title="' + I18N.tooltipDelete + '"><img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" /></button>' +
            '</span>' +
          '</div>' +
          '<div class="sett-row-body">' +
            '<div class="field"><label>' + I18N.fieldName + '</label><input type="text" name="device_name[]" /></div>' +
            '<div class="field-choice js-mode-choice">' +
              '<label class="field-check">' +
                '<input type="radio" name="device_mode[]" value="wol" class="js-mode-wol" /> ' + I18N.fieldWol +
              '</label>' +
              '<label class="field-check">' +
                '<input type="radio" name="device_mode[]" value="url" class="js-mode-url" /> ' + I18N.fieldUrl +
              '</label>' +
              '<p class="field-hint"></p>' +
            '</div>' +
            '<div class="field-grid js-wol-fields">' +
              '<div class="field"><label>' + I18N.fieldMac + '</label><input type="text" name="device_mac[]" /></div>' +
              '<div class="field"><label>' + I18N.fieldIp + '</label><input type="text" name="device_ip[]" /></div>' +
            '</div>' +
            '<div class="field js-url-field" hidden>' +
              '<label>' + I18N.fieldUrlValue + '</label><input type="text" name="device_url[]" placeholder="https://…" />' +
            '</div>' +
            '<label class="field-check">' +
              '<input type="checkbox" name="device_shutdown[]" value="1" /> ' + I18N.fieldShutdown +
            '</label>' +
            '<label class="field-check">' +
              '<input type="checkbox" name="device_reboot[]" value="1" /> ' + I18N.fieldReboot +
            '</label>' +
            '<div class="field-grid js-ssh-fields" hidden>' +
              '<div class="field"><label>' + I18N.fieldSshUser + '</label><input type="text" name="device_ssh_user[]" /></div>' +
              '<div class="field"><label>' + I18N.fieldSshPass + '</label><input type="password" name="device_ssh_pass[]" /></div>' +
            '</div>' +
          '</div>';

        /* Fill in the values from the modal. */
        var title = row.querySelector('.sett-row-head .row-title');
        var name  = row.querySelector('input[name="device_name[]"]');
        var mac   = row.querySelector('input[name="device_mac[]"]');
        var ip    = row.querySelector('input[name="device_ip[]"]');
        var check = row.querySelector('input[name="device_shutdown[]"]');
        var rcheck = row.querySelector('input[name="device_reboot[]"]');
        var su    = row.querySelector('input[name="device_ssh_user[]"]');
        var sp    = row.querySelector('input[name="device_ssh_pass[]"]');
        var wol   = row.querySelector('.js-mode-wol');
        var urRadio = row.querySelector('.js-mode-url');
        var urlIn   = row.querySelector('input[name="device_url[]"]');

        name.value = (v.name || '').trim();
        mac.value  = (v.mac || '').trim();
        ip.value   = (v.ip || '').trim();
        su.value   = (v.ssh_user || '').trim();
        sp.value   = (v.ssh_pass || '');
        check.checked = !!v.shutdown;
        rcheck.checked = !!v.reboot;
        if (wol && urRadio) { wol.checked = !v.viaUrl; urRadio.checked = !!v.viaUrl; }
        if (urlIn) { urlIn.value = (v.url || '').trim(); }

        /* Show the SSH fields right away when shutdown or reboot is on. */
        var sshFields = row.querySelector('.js-ssh-fields');
        if (sshFields) { sshFields.hidden = !(v.shutdown || v.reboot); }

        var titleText = (v.name || '').trim();
        title.textContent = titleText || I18N.newDevice;

        bindModeToggle(row);

        return row;
      }

      /* ----- Build a user row (filled from the add modal) ----- */
      function buildUserRow(v){
        v = v || {};
        var row = document.createElement('div');
        row.className = 'sett-row';
        row.setAttribute('data-row', 'user');
        var deleteBtn = '<button type="button" class="icon-btn danger js-delete" title="' + I18N.tooltipDelete + '"><img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" /></button>';
        row.innerHTML =
          '<div class="sett-row-head">' +
            '<span class="chevron">&#9654;</span>' +
            '<span class="row-title"></span>' +
            '<span class="row-actions">' + deleteBtn + '</span>' +
          '</div>' +
          '<div class="sett-row-body">' +
            '<div class="field"><label>' + I18N.fieldUsername + '</label><input type="text" name="user_name[]" /></div>' +
            '<div class="field"><label>' + I18N.fieldPassword + '</label><input type="password" name="user_pass[]" /></div>' +
            '<div class="field"><label class="field-check"><input type="checkbox" name="user_settings[]" /> ' + I18N.fieldSettingsAccess + '</label>' +
            '<p class="field-hint user-settings-hint">' + I18N.hintLastUser + '</p></div>' +
          '</div>';

        var title = row.querySelector('.sett-row-head .row-title');
        var name  = row.querySelector('input[name="user_name[]"]');
        var pass  = row.querySelector('input[name="user_pass[]"]');
        var sett  = row.querySelector('input[name="user_settings[]"]');

        name.value = (v.name || '').trim();
        pass.value = (v.pass || '');
        sett.value = (v.name || '').trim();
        sett.checked = !!v.settings;

        title.textContent = (v.name || '').trim() || I18N.newUser;

        return row;
      }

      /* ----- Wiring for a freshly added row ----- */
      function wireRow(row){
        bindMove(row);
        bindDelete(row);
        bindSshToggle(row);
        syncRowNames();
      }

      /* ----- Wire the existing rows on page load ----- */
      $$('.sett-row').forEach(function(row){
        if (row.getAttribute('data-row') === 'device') {
          bindMove(row);
          bindModeToggle(row);
          bindSshToggle(row);
        }
        bindDelete(row);
      });
      /* Unique per-row field names (see syncRowNames). */
      syncRowNames();

      /* ----- Give every user row a trash button (when >=2 users exist),
        hide it when only ONE user remains. ----- */
      function ensureUserTrash(){
        var userRows = $$('#users-list .sett-row');
        var total = userRows.length;
        userRows.forEach(function(row){
          var head = row.querySelector('.sett-row-head');
          if (!head) { return; }
          var del = row.querySelector('.js-delete');
          if (total > 1) {
            if (!del) {
              var span = document.createElement('span');
              span.className = 'row-actions';
              span.innerHTML = '<button type="button" class="icon-btn danger js-delete" title="' + I18N.tooltipDelete + '"><img class="icon-delete" src="../../systemdata/images/Buttons_etc/trash.svg" alt="" /></button>';
              head.appendChild(span);
              bindDelete(row);
            }
          } else {
            /* Only one user left: remove any trash button. */
            if (del) {
              var wrap = del.closest('.row-actions');
              if (wrap) { wrap.parentNode.removeChild(wrap); }
            }
          }
        });

        /* The LAST user must always keep the settings access. */
        var single = (total === 1);
        userRows.forEach(function(row){
          var cb = row.querySelector('input[name="user_settings[]"]');
          var hint = row.querySelector('.user-settings-hint');
          if (!cb) { return; }
          cb.disabled = single;
          if (single) { cb.checked = true; }
          if (hint) { hint.style.display = single ? 'block' : 'none'; }
        });
      }

      /* ----- Add device: open the modal, add on confirm ----- */
      var devicesList = document.getElementById('devices-list');
      var addDevice = $('.js-add-device');
      var devModal  = document.getElementById('modal-device');
      var devHint   = document.getElementById('m-dev-hint');

      function openDevModal(){
        document.getElementById('m-dev-name').value = '';
        document.getElementById('m-dev-mac').value = '';
        document.getElementById('m-dev-ip').value = '';
        document.getElementById('m-dev-url').value = '';
        document.getElementById('m-dev-ssh-user').value = '';
        document.getElementById('m-dev-ssh-pass').value = '';
        document.getElementById('m-dev-shutdown').checked = false;
        document.getElementById('m-dev-reboot').checked = false;
        /* Start mode: normal WoL on every open. */
        document.getElementById('m-dev-mode-wol').checked = true;
        document.getElementById('m-dev-wol-fields').hidden = false;
        document.getElementById('m-dev-url-field').hidden = true;
        document.getElementById('m-dev-ssh-fields').hidden = true;
        devHint.style.display = 'none';
        devModal.hidden = false;
        document.getElementById('m-dev-name').focus();
      }
      function closeDevModal(){ devModal.hidden = true; }
      if (addDevice) addDevice.addEventListener('click', openDevModal);
      if (document.getElementById('m-dev-cancel')) {
        document.getElementById('m-dev-cancel').addEventListener('click', closeDevModal);
      }
      /* Switching the start mode in the modal shows the URL field
         in ADDITION to the MAC + IP fields (which are always shown). */
      (function(){
        var wol = document.getElementById('m-dev-mode-wol');
        var ur  = document.getElementById('m-dev-mode-url');
        if (!wol || !ur) { return; }
        function refresh(){
          var isUrl = ur.checked;
          document.getElementById('m-dev-url-field').hidden  = !isUrl;
        }
        wol.addEventListener('change', refresh);
        ur.addEventListener('change', refresh);
      })();
      /* Shutdown/reboot in the modal: the SSH fields only appear when
         either checkbox is on. */
      (function(){
        var shut = document.getElementById('m-dev-shutdown');
        var rebo = document.getElementById('m-dev-reboot');
        var ssh  = document.getElementById('m-dev-ssh-fields');
        if (!shut || !rebo || !ssh) { return; }
        function refresh(){
          ssh.hidden = !(shut.checked || rebo.checked);
        }
        shut.addEventListener('change', refresh);
        rebo.addEventListener('change', refresh);
        refresh();
      })();
      var devOk = document.getElementById('m-dev-ok');
      if (devOk) devOk.addEventListener('click', function(){
        var name = document.getElementById('m-dev-name').value;
        var mac  = document.getElementById('m-dev-mac').value;
        var ip   = document.getElementById('m-dev-ip').value;
        var url  = document.getElementById('m-dev-url').value;
        var viaUrl = document.getElementById('m-dev-mode-url').checked;
        var shut = document.getElementById('m-dev-shutdown').checked;
        var reboot = document.getElementById('m-dev-reboot').checked;
        var su   = document.getElementById('m-dev-ssh-user').value;
        var sp   = document.getElementById('m-dev-ssh-pass').value;

        /* Mandatory: name, plus either WoL data (MAC + IP) or – in URL mode –
           a web address. If shutdown or reboot checked: SSH user + pass. */
        if (!name.trim()) {
          devHint.textContent = I18N.hintDeviceRequired;
          devHint.style.display = 'block';
          return;
        }
        if (viaUrl) {
          if (!url.trim()) {
            devHint.textContent = I18N.hintDeviceUrl;
            devHint.style.display = 'block';
            return;
          }
        } else if (!mac.trim() || !ip.trim()) {
          devHint.textContent = I18N.hintDeviceRequired;
          devHint.style.display = 'block';
          return;
        }
        if ((shut || reboot) && (!su.trim() || !sp.trim())) {
          devHint.textContent = I18N.hintDeviceSsh;
          devHint.style.display = 'block';
          return;
        }

        var row = buildDeviceRow({name:name, mac:mac, ip:ip, url:url, viaUrl:viaUrl, shutdown:shut, reboot:reboot, ssh_user:su, ssh_pass:sp});
        devicesList.appendChild(row);
        wireRow(row);
        closeDevModal();
      });
      /* Close on the dimmed edge. */
      if (devModal) devModal.addEventListener('click', function(e){
        if (e.target === devModal) { closeDevModal(); }
      });

      /* ----- Add user: open the modal, add on confirm ----- */
      var usersList = document.getElementById('users-list');
      var addUser = $('.js-add-user');
      var usrModal  = document.getElementById('modal-user');
      var usrHint   = document.getElementById('m-user-hint');

      function openUsrModal(){
        document.getElementById('m-user-name').value = '';
        document.getElementById('m-user-pass').value = '';
        document.getElementById('m-user-settings').checked = false;
        usrHint.style.display = 'none';
        usrModal.hidden = false;
        document.getElementById('m-user-name').focus();
      }
      function closeUsrModal(){ usrModal.hidden = true; }
      if (addUser) addUser.addEventListener('click', openUsrModal);
      if (document.getElementById('m-user-cancel')) {
        document.getElementById('m-user-cancel').addEventListener('click', closeUsrModal);
      }
      var usrOk = document.getElementById('m-user-ok');
      if (usrOk) usrOk.addEventListener('click', function(){
        var name = document.getElementById('m-user-name').value;
        var pass = document.getElementById('m-user-pass').value;
        var sett = document.getElementById('m-user-settings').checked;
        if (!name.trim() || !pass) {
          usrHint.textContent = I18N.hintUserRequired;
          usrHint.style.display = 'block';
          return;
        }
        var row = buildUserRow({name:name, pass:pass, settings:sett});
        usersList.appendChild(row);
        wireRow(row);
        ensureUserTrash();
        closeUsrModal();
      });
      if (usrModal) usrModal.addEventListener('click', function(e){
        if (e.target === usrModal) { closeUsrModal(); }
      });

      /* ----- Users form: keep every settings checkbox in sync with the
         username field (works even after a user is renamed). ----- */
      var usersForm = document.getElementById('users-form');
      if (usersForm) usersForm.addEventListener('submit', function(){
        $$('#users-list .sett-row').forEach(function(row){
          var nm = row.querySelector('input[name="user_name[]"]');
          var cb = row.querySelector('input[name="user_settings[]"]');
          if (nm && cb) { cb.value = nm.value.trim(); }
        });
      });

      /* ----- Translation engine tab: show/hide the address field and
             update the service status bar ----- */
      /* The LibreTranslate address matters for "Automatic" and
         "Only LibreTranslate" (both may use the own server). The status bar
         above it shows which service is in use (or the error). */
      var trRadios = $$('input[name="translation_engine"]');
      var trUrlWrap = document.querySelector('.tr-url-wrap');
      var trStatusBar = document.getElementById('tr-status-bar');
      function syncTrStatus(){
        var checked = document.querySelector('input[name="translation_engine"]:checked');
        var val = checked ? checked.value : '';
        var brauchtUrl = (val === 'libretranslate' || val === 'auto');
        if (trUrlWrap) { trUrlWrap.hidden = !brauchtUrl; }

        if (!trStatusBar) { return; }
        if (val === 'none') {
          trStatusBar.className = 'tr-status is-none';
          trStatusBar.textContent = I18N.trStatusNone;
          return;
        }
        /* "Automatic": first reachable service of the fallback chain. */
        if (val === 'auto') {
          var chain = ['libretranslate', 'mymemory', 'google'];
          for (var i = 0; i < chain.length; i++) {
            if (I18N.trReach[chain[i]]) {
              trStatusBar.className = 'tr-status is-ok';
              trStatusBar.textContent = I18N.trStatusAuto.replace('%service%', I18N.trServices[chain[i]]);
              return;
            }
          }
          trStatusBar.className = 'tr-status is-error';
          trStatusBar.textContent = I18N.trStatusError;
          return;
        }
        /* Fixed mode: show whether exactly this service is reachable. */
        if (I18N.trReach[val]) {
          trStatusBar.className = 'tr-status is-ok';
          trStatusBar.textContent = I18N.trStatusReachable.replace('%service%', I18N.trServices[val]);
        } else {
          trStatusBar.className = 'tr-status is-error';
          trStatusBar.textContent = I18N.trStatusError;
        }
      }
      trRadios.forEach(function(r){ r.addEventListener('change', syncTrStatus); });
      syncTrStatus();

      /* ----- Keep the "?" help tooltip at the mouse position ----- */
      /* The tooltip's TOP-LEFT corner sits where the mouse is. Only when it
         would stick out on the right or below, it is nudged back inside. */
      $$('.tr-help').forEach(function(h){
        var tip = h.querySelector('.tr-tip');
        if (!tip) { return; }
        function place(e){
          var x = e.clientX, y = e.clientY;
          /* Keyboard focus has no mouse position -> offer next to the "?". */
          if (!x && !y) {
            var r = h.getBoundingClientRect();
            x = r.left + 10; y = r.top + 10;
          }
          var w  = tip.offsetWidth;
          var hh = tip.offsetHeight;
          var vw = window.innerWidth  || document.documentElement.clientWidth;
          var vh = window.innerHeight || document.documentElement.clientHeight;
          var left = x, top = y;
          if (left + w > vw) { left = Math.max(6, vw - w - 6); }
          if (top + hh > vh) { top  = Math.max(6, vh - hh - 6); }
          tip.style.left = left + 'px';
          tip.style.top  = top + 'px';
        }
        function reset(){
          tip.style.left = '';
          tip.style.top  = '';
        }
        /* The tooltip only becomes visible through the CSS :hover/:focus rule,
           so measure it just after it was shown. */
        h.addEventListener('mouseenter', function(e){ setTimeout(function(){ place(e); }, 0); });
        h.addEventListener('focus',      function(e){ setTimeout(function(){ place(e); }, 0); });
        h.addEventListener('mouseleave', reset);
        h.addEventListener('blur',       reset);
      });

      /* ----- Server: reload the page on the new port after a save ----- */
      if (I18N.restartUrl) {
        window.setTimeout(function(){
          window.location.href = I18N.restartUrl;
        }, 3000);
      }
    })();
  </script>

  </body>
</html>
