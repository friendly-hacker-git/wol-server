<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   PHP LOGIN GUARD ("real" protection via PHP session)
   ============================================================================
   - Include this file into every page you want to protect.
   - If you are not logged in, php_auth_guard() redirects you to the login
     page. The credentials live in "settings/php-auth-config.php".
   - There are TWO permissions:
       1. The normal login (all users)      -> the WoL status page.
       2. The settings permission (only the users listed in
          "$AUTH_SETTINGS_USERS")           -> the settings page.
   ============================================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Determines the login page relative to the script that was just called.
   Works from any folder: the page itself ("/status"), the scripts folder
   ("/status/scripts") and the settings folder ("/status/settings"). */
function php_auth_login_url() {
    $dir  = dirname($_SERVER['SCRIPT_NAME']); /* e.g. "/status", "/status/scripts" or "/status/settings" */
    $base = basename($dir);

    if ($base === 'scripts') {
        return $dir . '/login.php';
    }
    if ($base === 'settings') {
        return rtrim(dirname($dir), '/') . '/scripts/login.php';
    }
    return rtrim($dir, '/') . '/scripts/login.php';
}

/* Checks the login. Not logged in => redirect to the login page. */
/* Reads the login-bypass flag from the config file ("Access" tab of the
   settings page). true = the whole page opens WITHOUT any login. */
function php_auth_bypass() {
    $AUTH_BYPASS = false;
    if (is_file(__DIR__ . '/../settings/php-auth-config.php')) {
        include __DIR__ . '/../settings/php-auth-config.php';
    }
    return !empty($AUTH_BYPASS);
}

function php_auth_guard() {
    if (php_auth_bypass()) { return; }
    if (empty($_SESSION['php_auth'])) {
        header('Location: ' . php_auth_login_url());
        exit;
    }
}

/* The URL of the WoL status page (index.php), no matter where the current
   script lives. Used to send users back who may NOT open the settings. */
function php_auth_status_url() {
    $dir  = dirname($_SERVER['SCRIPT_NAME']); /* e.g. "/status", "/status/scripts" or "/status/settings" */
    $base = basename($dir);
    if ($base === 'scripts' || $base === 'settings') {
        return rtrim(dirname($dir), '/') . '/index.php';
    }
    return rtrim($dir, '/') . '/index.php';
}

/* May the logged-in user open the settings page? */
function php_auth_can_settings() {
    if (php_auth_bypass()) { return true; }
    return !empty($_SESSION['php_auth']) && !empty($_SESSION['php_auth_settings']);
}

/* Checks the login AND the settings permission. */
/* Not logged in => login page. No settings permission => status page. */
function php_auth_guard_settings() {
    if (php_auth_bypass()) { return; }
    if (empty($_SESSION['php_auth'])) {
        header('Location: ' . php_auth_login_url());
        exit;
    }
    if (empty($_SESSION['php_auth_settings'])) {
        header('Location: ' . php_auth_status_url());
        exit;
    }
}