<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   WOL-SEND.PHP - send a Wake-on-LAN magic packet
   ============================================================================
   Used by the manual start action (startup.php) and by the background
   scheduler (scheduler.php). Two routes are tried:
     1. PHP sockets (SO_BROADCAST) - fastest, needs the sockets extension.
     2. python3 startup.py - fallback when sockets are not available.
   ============================================================================ */

/* Broadcast address of the local network. Change it if your network uses
   a different subnet (e.g. 192.168.0.255). */
function wol_broadcast() {
    return '192.168.0.255';
}

/* Route 1: PHP sockets. */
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

/* Route 2: python3 helper script. */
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

/* Sends the magic packet for one MAC address. Returns true on success. */
function wol_send_mac($mac, &$err, $broadcast = null) {
    $err = '';
    $mac = trim((string)$mac);
    if ($mac === '') { $err = 'No MAC address configured.'; return false; }
    if ($broadcast === null) { $broadcast = wol_broadcast(); }

    $ok = false;
    if (function_exists('socket_create')) {
        $ok = wol_send_via_sockets($broadcast, $mac, $err1);
        if ($ok) { return true; }
        $err = $err1;
    }
    if (wol_send_via_python($broadcast, $mac, $err2)) { return true; }
    $err = trim($err . ' ' . $err2);
    return false;
}
