<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   LOGIN CREDENTIALS  (PHP login)
   ============================================================================
   Change the logins below, then reload the page. Changes apply immediately –
   no restart needed.
   ============================================================================

   HOW TO ADD ANOTHER USER:
   ------------------------
   1. Open this file.
   2. Find the line of an existing user, e.g.

          'admin' => 'admin',

   3. Add a new line, e.g.

          'peter' => 'geheim123',

   4. IMPORTANT rules:
      - Write the new line BEFORE the closing ");".
      - Every username must be UNIQUE (it is the key of the list).
      - Do not forget the comma at the end of the line.
      - Usernames are case-sensitive ("Peter" is not "peter").
      - Passwords are stored as plain text – keep this file private.

   TWO PERMISSIONS:
   ----------------
   - EVERY user in $AUTH_USERS can log in and see the WoL status page.
   - ONLY the users listed in $AUTH_SETTINGS_USERS may ALSO open the
     settings page. There you can change this with a checkbox per user.
   ============================================================================ */

/* USERNAME => PASSWORD */
$AUTH_USERS = array(
    'admin' => 'admin',
);

/* Users listed here may also open the settings page. */
$AUTH_SETTINGS_USERS = array(
    'admin' => 1,
);

/* LOGIN SHOWN / BYPASSED (settings page, "Access" tab):
   false = the login is shown (default - the page is protected),
   true  = the login is bypassed: dashboard AND settings open WITHOUT
           any login (like an old "no password" release). Only use this
           on a trusted home network - ideally together with the
           "local only" access mode. */
$AUTH_BYPASS = false;