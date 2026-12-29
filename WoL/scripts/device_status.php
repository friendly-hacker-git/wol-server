<?php
/* ============================================================
   Made with Open Code (AI) for the world
   device_status.php
   Returns whether a device is "online" on the network (as JSON).
   The device data (IP, MAC) comes from device_config.php and stays
   on this server – it is NEVER sent to the browser.

   Call: device_status.php?id=1   (the ID from the device config)

   Answer: {"id":1,"online":true}
   ============================================================ */

require __DIR__ . '/access-guard.php';

header('Content-Type: application/json; charset=UTF-8');

include __DIR__ . '/../settings/device_config.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$online = false;

if (isset($DEVICES[$id])) {
    $d   = $DEVICES[$id];
    $mac = isset($d['mac']) ? $d['mac'] : '';
    $ip  = isset($d['ip'])  ? $d['ip']  : '';

    if ($ip !== '') {
        /* Active check via ping – reliable. */
        exec('ping -c 1 -W 2 ' . escapeshellarg($ip) . ' >/dev/null 2>&1', $out, $ret);
        $online = ($ret === 0);
    } else {
        /* Check the server's ARP table (/proc/net/arp). */
        $arp = @file('/proc/net/arp');
        if ($arp) {
            $macU = strtoupper($mac);
            foreach ($arp as $line) {
                if (stripos($line, $macU) !== false) { $online = true; break; }
            }
        }
    }
}

echo json_encode(array(
    'id'     => $id,
    'online' => $online
));