<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   ACCESS GUARD (public version "WoL")
   ============================================================================
   Enforces the access setting from settings/server-config.php:

     $SERVER_ACCESS = 'public'  -> everyone in the network may open the UI
     $SERVER_ACCESS = 'local'   -> ONLY localhost / 127.0.0.1 may open it

   Every entry point (main page, settings page and every script endpoint)
   includes this file FIRST. Under the built-in web server AND under
   Apache the behaviour is therefore identical.

   When the access mode changes, the settings page writes a restart
   request; start-server.sh then rebinds to 127.0.0.1 (local) or
   0.0.0.0 (public) as well. This guard is the safety net for Apache
   operation, where no rebinding takes place.
   ============================================================================ */

function access_guard_is_loopback($ip)
{
    return in_array($ip, array('127.0.0.1', '::1'), true);
}

function access_guard_enforce()
{
    $SERVER_ACCESS = 'public';
    $configFile = __DIR__ . '/../settings/server-config.php';
    if (is_file($configFile)) {
        include $configFile;
    }

    if ($SERVER_ACCESS !== 'local') {
        return;
    }

    $ip = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
        ? $_SERVER['REMOTE_ADDR'] : '';
    if (!access_guard_is_loopback($ip)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "403 Forbidden\n";
        echo "The web UI of this project is set to \"local only\".\n";
        echo "Access is allowed from this machine (localhost) only.\n";
        exit;
    }
}

access_guard_enforce();
