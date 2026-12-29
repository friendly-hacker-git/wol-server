<?php
/* ============================================================
   Made with Open Code (AI) for the world
   devices.php
   Returns the device list from the device configuration as JSON.
   It is requested by the status page (index.php).

   The device NAMES leave this server only in "scrambled" form
   (see wobble() below) and are unscrambled in the browser. That way no
   translation tool that scans the page can pick them up.

   MAC and IP addresses are NEVER sent to the browser – they are used
   only locally on this server (by device_status.php and startup.php).

   Answer: [{"id":1,"name":"<scrambled>","shutdown":false,"reboot":false,
             "can_wol":true,"url":""}]
   ============================================================ */

require __DIR__ . '/access-guard.php';

function wobble($s) {
    /* Simple byte-level XOR obfuscation (per character position) + base64.
       Deliberately NOT a real cipher – its only job is to keep the names
       out of plain text so translation tools cannot read them. The browser
       reverts it with the matching JavaScript (see status page). */
    $out = '';
    $len = strlen($s);
    for ($i = 0; $i < $len; $i++) {
        $out .= chr(ord($s[$i]) ^ (($i % 5) + 7));
    }
    return base64_encode($out);
}

header('Content-Type: application/json; charset=UTF-8');

include __DIR__ . '/../settings/device_config.php';

$list = array();
foreach ($DEVICES as $id => $d) {
    /* "can_wol" tells whether the device can really be woken via
       Wake-on-LAN. It is the default (missing "can_wol" = true).
       A device WITHOUT WoL but with a start address gets "url" set;
       the start button then opens that address in a new tab instead
       of sending a WoL packet. RULE: WoL wins over the URL (if both
       are active, the URL is ignored). */
    $canWol = !array_key_exists('can_wol', $d) || !empty($d['can_wol']);
    $viaUrl = isset($d['start_via_url']) && !empty($d['start_via_url']);
    $url    = (!$canWol && $viaUrl && isset($d['url'])) ? $d['url'] : '';

    $list[] = array(
        'id'   => $id,
        'name' => wobble(isset($d['name']) && $d['name'] !== '' ? $d['name'] : ('Device ' . $id)),
        /* "shutdown"=true only if remote shutdown via SSH is really
           set up (otherwise the button stays a start button).
           The password is NEVER sent to the page. */
        'shutdown' => isset($d['shutdown_on_lan'])
                   && $d['shutdown_on_lan']
                   && isset($d['ssh_user'])
                   && $d['ssh_user'] !== '',
        /* "reboot"=true only if remote reboot via SSH is really
           set up (same checks as "shutdown"). */
        'reboot' => isset($d['reboot_on_lan'])
                 && $d['reboot_on_lan']
                 && isset($d['ssh_user'])
                 && $d['ssh_user'] !== '',
        'can_wol' => $canWol,
        'url'     => $url,
    );
}

echo json_encode($list);