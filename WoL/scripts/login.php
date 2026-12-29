<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   LOGIN PAGE (public version)
   ============================================================================ */

require __DIR__ . '/access-guard.php';

require __DIR__ . '/php-auth.php';
require __DIR__ . '/../settings/php-auth-config.php';
require __DIR__ . '/autotranslate/i18n.php';

/* Already logged in? Then go straight to the status page. */
if (!empty($_SESSION['php_auth'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';

/* The settings permission list is optional – start empty if it is missing. */
$AUTH_SETTINGS_USERS = isset($AUTH_SETTINGS_USERS) ? $AUTH_SETTINGS_USERS : array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = isset($_POST['user']) ? trim($_POST['user']) : '';
    $pass = isset($_POST['pass']) ? $_POST['pass'] : '';

    if (isset($AUTH_USERS[$user]) && $AUTH_USERS[$user] === $pass) {
        session_regenerate_id(true);
        $_SESSION['php_auth'] = true;
        $_SESSION['php_auth_user']     = $user;
        /* Settings access: from the permission list OR automatically if
           this is the ONLY user (otherwise nobody could log in to the
           settings anymore). */
        $_SESSION['php_auth_settings'] = isset($AUTH_SETTINGS_USERS[$user]) || count($AUTH_USERS) === 1;
        header('Location: ../index.php');
        exit;
    }

    $error = t('login.failed');
}
?>
<!DOCTYPE html>
<html lang="<?php echo i18n_html_lang(); ?>">
<head>
  <meta charset="UTF-8">
  <base />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo t('login.title'); ?></title>

  <link rel="shortcut icon" href="../../systemdata/images/Favicon/favicon.ico">
  <link rel="icon" type="image/png" href="../../systemdata/images/Favicon/favicon.png" sizes="32x32">

  <!-- CSS: exactly like on the other pages. -->
  <link rel="stylesheet" href="../../systemdata/css/base.layout.css?v=23" type="text/css" media="all" />
</head>
<body class="no-js tmpl-index html-default layout-1col_3 lang-en page-login">

  <div class="login-overlay">
    <div class="login-box">
      <h2 class="login-title"><?php echo t('login.title'); ?></h2>

      <?php if ($error !== '') { ?>
        <p class="login-error" id="login-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
      <?php } ?>

      <form method="post" action="login.php">
        <label class="login-label" for="user"><?php echo t('login.username'); ?></label>
        <input class="login-input" type="text" id="user" name="user" autocomplete="username" autofocus />
        <label class="login-label" for="pass"><?php echo t('login.password'); ?></label>
        <input class="login-input" type="password" id="pass" name="pass" autocomplete="current-password" />
        <input type="submit" value="<?php echo t('login.submit'); ?>" />
      </form>
    </div>
  </div>

  <!-- Watermark: this page does not show the brand line anywhere else. -->
  <div class="corner-watermark"><?php echo t('brand.tagline'); ?></div>

</body>
</html>