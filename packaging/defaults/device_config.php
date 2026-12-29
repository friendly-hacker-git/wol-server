<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   DEVICE CONFIGURATION - written by the settings page (settings/index.php)
   ============================================================================ */

/* The background scheduler and the schedule library load this file without a
   browser session; they set $WOL_SKIP_AUTH before including it. */
if (empty($WOL_SKIP_AUTH)) {
    require_once __DIR__ . '/../scripts/php-auth.php';
    php_auth_guard();
}

$DEVICES = array(
    1 => array(
        'name' => 'My Device',
        'mac'  => 'AA:BB:CC:DD:EE:FF',
        'ip'   => '192.168.0.100',
        'shutdown_on_lan' => false,
        'reboot_on_lan'   => false,
        'ssh_user'        => '',
        'ssh_pass'        => '',
    ),
);