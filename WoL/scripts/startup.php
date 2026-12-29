<?php
/* ============================================================
   Made with Open Code (AI) for the world
   STARTUP.PHP – Start (WoL) or shutdown (SSH) a device.
   The device data comes from device_config.php.

   Start call:     startup.php?id=1              (WoL magic packet)
   Shutdown call:  startup.php?id=1&action=shutdown
                   (runs "shutdown -h now" via SSH; only if
                   shutdown_on_lan + ssh_user are configured)
   Reboot call:    startup.php?id=1&action=reboot
                   (runs "shutdown -r now" via SSH; only if
                   reboot_on_lan + ssh_user are configured)
   Debug:          startup.php?id=1&debug=1
                   (shows ALL intermediate steps in the browser)
   ============================================================ */

require __DIR__ . '/access-guard.php';

error_reporting(E_ALL);
ini_set('display_errors', '1');

$debug  = isset($_GET['debug']);
if ($debug) { header('Content-Type: text/plain; charset=UTF-8'); }

$BROADCAST = '192.168.1.255';

include __DIR__ . '/../settings/device_config.php';

$id     = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = isset($_GET['action']) ? $_GET['action'] : 'start';

if ($debug) {
    echo "=== startup.php DEBUG ===\n";
    echo "id                      : $id\n";
    echo "action                  : $action\n";
    echo "Broadcast               : $BROADCAST\n";
    echo "Devices in device_config: " . implode(', ', array_keys($DEVICES)) . "\n";
    echo "sshpass available       : " . var_export(trim(@shell_exec('command -v sshpass')) !== '', true) . "\n\n";
}

/* --- WoL: magic packet via sockets (SO_BROADCAST) ---------------------- */
function wol_send_via_sockets($broadcast, $mac, &$err) {
    $err    = '';
    $hex    = str_repeat('FF', 6) . str_repeat(str_replace(':', '', strtoupper($mac)), 16);
    $packet = pack('H*', $hex);

    $sock = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
    if ($sock === false) { $err = 'socket_create failed'; return false; }
    @socket_set_option($sock, SOL_SOCKET, SO_BROADCAST, 1);
    $ok = @socket_sendto($sock, $packet, strlen($packet), 0, $broadcast, 9);
    if ($ok === false) {
        $err = 'socket_sendto: error #' . socket_last_error($sock);
        socket_clear_error($sock);
    }
    socket_close($sock);
    return ($ok !== false && $ok > 0);
}

/* --- WoL: fallback via startup.py (python3) ---------------------------- */
function wol_send_via_python($broadcast, $mac, &$err) {
    $err = '';
    $py  = __DIR__ . '/startup.py';
    $cmd = "PATH=/usr/local/bin:/usr/bin:/bin python3 " . escapeshellarg($py)
         . ' ' . escapeshellarg($broadcast) . ' ' . escapeshellarg($mac) . ' 2>&1';
    $out = array();
    @exec($cmd, $out, $ret);
    if ($ret === 0) { return true; }
    $err = "python3 exit=$ret: " . implode(' | ', $out);
    return false;
}

/* --- SSH command on the device ------------------------------------------ */
function run_ssh_cmd($host, $user, $pass, $remote_cmd, &$err) {
    $err = '';
    if ($pass !== '') {
        /* Password login (sshpass): sshpass answers ssh's password prompt on
           its own TTY. "BatchMode=yes" would SUPPRESS that prompt - then
           sshpass could NEVER send the password (the command would fail).
           So NO BatchMode here, ssh must show the prompt for sshpass. */
        $ssh = 'ssh -o StrictHostKeyChecking=no -o ConnectTimeout=5 '
             . escapeshellarg($user . '@' . $host) . ' ' . escapeshellarg($remote_cmd);
        $cmd = "PATH=/usr/local/bin:/usr/bin:/bin sshpass -p " . escapeshellarg($pass) . ' ' . $ssh . ' 2>&1';
    } else {
        /* Key login (no password in config): BatchMode=yes makes ssh fail
           IMMEDIATELY if no matching key exists for the web server user
           (no long wait for a password prompt that would not appear
           without a TTY anyway). */
        $ssh = 'ssh -o StrictHostKeyChecking=no -o ConnectTimeout=5 -o BatchMode=yes '
             . escapeshellarg($user . '@' . $host) . ' ' . escapeshellarg($remote_cmd);
        $cmd = "PATH=/usr/local/bin:/usr/bin:/bin " . $ssh . ' 2>&1';
    }
    $out = array();
    @exec($cmd, $out, $ret);
    if ($ret === 0) { return true; }
    $err = "ssh exit=$ret: " . implode(' | ', $out);
    return false;
}

/* --- the actual work --------------------------------------------------- */
if (isset($DEVICES[$id])) {
    $d   = $DEVICES[$id];
    $mac = isset($d['mac']) ? $d['mac'] : '';
    $ip  = isset($d['ip'])  ? $d['ip']  : '';

    if ($action === 'shutdown' || $action === 'reboot') {
        /* Path fix for the remote host: in NON-interactive SSH sessions the
           target's shell often gets a REDUCED PATH in which "shutdown"
           (usually in /sbin/ or /usr/sbin/) is NOT found ("sh: shutdown:
           not found"). This prefix exports the sbin folders ADDITIONALLY
           to the existing PATH - so the shell finds the tool on every
           full Linux (Debian, Ubuntu, Fedora, Arch).
           IMPORTANT: no single quotes inside the remote command, because
           the whole command is later wrapped UNIFORMLY per escapeshellarg()
           in single quotes - inner single quotes would break the chain. */
        $remote_cmd = 'export PATH=$PATH:/usr/sbin:/sbin; '
                    . (($action === 'shutdown') ? 'shutdown -h now' : 'shutdown -r now');
        $cfg_key    = ($action === 'shutdown') ? 'shutdown_on_lan' : 'reboot_on_lan';
        $canRun     = !empty($d[$cfg_key]) && !empty($d['ssh_user']) && $ip !== '';
        if ($debug) {
            echo "$action possible          : " . var_export($canRun, true) . "\n";
            echo "device                  : " . (isset($d['name']) ? $d['name'] : $id) . " ($ip)\n\n";
        }
        if ($canRun) {
            $ok = run_ssh_cmd($ip, $d['ssh_user'], isset($d['ssh_pass']) ? $d['ssh_pass'] : '', $remote_cmd, $err);
            if ($debug) { echo "result                  : " . var_export($ok, true) . "\n"; if ($err !== '') { echo "error                   : $err\n"; } }
        } elseif ($debug) {
            echo "error                   : $action not configured ($cfg_key and ssh_user required)\n";
        }

    } else {
        if ($mac !== '') {
            if ($debug) { echo "sending WoL to $BROADCAST  MAC=$mac  (" . strlen($mac) . " chars)\n"; }
            $ok1 = false;
            if (function_exists('socket_create')) {
                $ok1 = wol_send_via_sockets($BROADCAST, $mac, $err1);
                if ($debug) { echo "route 1 (sockets)       : " . var_export($ok1, true) . "\n"; if ($err1 !== '') { echo "                           $err1\n"; } }
            } elseif ($debug) {
                echo "route 1 (sockets)       : skipped (not installed)\n";
            }
            $ok = $ok1;
            if (!$ok) {
                $ok = wol_send_via_python($BROADCAST, $mac, $err2);
                if ($debug) { echo "route 2 (python3 exec)  : " . var_export($ok, true) . "\n"; if ($err2 !== '') { echo "                           $err2\n"; } }
            }
            if ($debug) { echo "\nTOTAL                   : " . var_export($ok, true) . "\n"; }
        } elseif ($debug) {
            echo "id=$id has NO MAC address!\n";
        }
    }
} elseif ($debug) {
    echo "id=$id NOT FOUND (QUERY=" . $_SERVER['QUERY_STRING'] . ")\n";
}

if ($debug) {
    echo "\n=== END DEBUG ===\n";
    exit;
}

header('Location: ../index.php');
exit;