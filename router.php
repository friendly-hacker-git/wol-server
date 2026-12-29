<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   ROUTER FOR THE PHP BUILT-IN WEB SERVER (WoL, with password)
   ============================================================================
   start-server.sh starts PHP like this:

       php -S 0.0.0.0:8090 -t "<project folder>" "<project folder>/router.php"

   The project folder is the web root, so the shared "systemdata" folder
   and the "WoL" app folder can both be reached. This router blocks the
   private "data" folder (restart requests), because the built-in PHP
   server does not read .htaccess files.

   For Apache/nginx use the included data/.htaccess or deny "/data/" in
   the server configuration as well.
   ============================================================================ */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = str_replace('\\', '/', $path);

/* Block the data folder and every hidden file/folder (.htaccess, .git, ...). */
$isData   = (bool)preg_match('#^/data(/|$)#i', $path);
$isHidden = (bool)preg_match('#(^|/)\.[^/]+#', $path);

/* Extra safety: never serve raw data/log/lock files from anywhere. */
$isPrivateFile = (bool)preg_match('#\.(json|log|lock|tmp)$#i', $path);

if ($isData || $isHidden || $isPrivateFile) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "403 Forbidden\n";
    exit;
}

/* Everything else is served normally by the built-in PHP server. */
return false;
