<?php
/* ============================================================================
   Made with Open Code (AI) for the world
   I18N / LANGUAGE SYSTEM  (public version "WoL")
   ============================================================================
   Every visible text lives in this ONE file ("translation strings").

   How it works:
     1. The browser's language is read from "Accept-Language".
     2. English (en) and German (de) are maintained by hand in the two
        tables $I18N_EN and $I18N_DE below.
     3. Every other language is translated automatically – through a
        translation engine that you choose in the settings page
        ("Translation engine" tab):
- "auto"            : LibreTranslate is used IF it is reachable,
                                  otherwise MyMemory – and if that fails,
                                  Google Cloud Translate is the last resort.
           - "Only MyMemory"   : always MyMemory (free web service).
           - "Only LibreTranslate": always your own LibreTranslate server
                                    (the URL is stored in translation-config.php).
           - "Only Google Cloud Translate": always the Google web service.
           - "No Translation"  : the interface always stays English – fastest
                                 and most friendly to the server.
        The result is cached in the folder "i18n-cache/<lang>.php", so every
        language is translated only once (first time it is requested).
     4. If the automatic translation fails, everything falls back to English
        (= the "No Translation" behaviour).

   IMPORTANT: Device names are NEVER sent to a translation service – the
   settings page and the status page keep them scrambled (see devices.php).

   Use in the pages:   require .../scripts/autotranslate/i18n.php;
                       echo t('login.username');          // works
                       echo t('modal.shutdown.msg', array('%name%' => $name));
   ============================================================================ */

/* ------------------------------------------------------------------ */
/*  English strings (the base – also used as the fallback language).   */
/* ------------------------------------------------------------------ */

$I18N_EN = array(

    /* Branding line (is translated on purpose – see AGENTS.md decision). */
    'brand.tagline'             => 'Made with Open Code (AI) for the world',

    /* Shared / all pages */
    'noscript.1'                => 'JavaScript seems to be disabled in your browser.',
    'noscript.2'                => 'You must enable JavaScript to use all functions on this website.',
    'header.back'               => 'Back',
    'header.logout'             => 'Logout',

    /* Login page */
    'login.title'               => 'Login',
    'login.username'            => 'Username',
    'login.password'            => 'Password',
    'login.submit'              => 'Log in',
    'login.failed'              => 'Login failed.',

    /* Status page (index.php) */
    'page.status.title'         => 'Device state',
    'header.settings.title'     => 'Settings',
    'header.theme'              => 'Switch color scheme',
    'status.offline'            => 'offline',
    'status.waiting'            => 'waiting for response',
    'status.pinged'             => 'woken',
    'status.online'             => 'online',
    'status.redirected'         => 'redirected',
    'big.start'                 => 'start device',
    'big.checking'              => 'checking status',
    'big.waiting'               => 'waiting',
    'big.running'               => 'running',
    'big.redirected'            => 'redirected',
    'circle.aria'               => 'Start device',
    'circle.tooltip'            => 'Click = start device',
    'card.start'                => 'start',
    'card.running'              => 'running',
    'shutdown.btn'              => 'shutdown',
    'modal.shutdown.title'      => 'Shut down the device?',
    'modal.shutdown.msg'        => 'Really wanna shut down "%name%"?',
    /* Lower case "reboot" – matches the lower case "shutdown" on the
       shutdown button above. */
    'reboot.btn'                => 'reboot',
    'modal.reboot.title'        => 'Reboot the device?',
    'modal.reboot.msg'          => 'Really wanna reboot "%name%"?',
    'btn.yes'                   => 'Yes',
    'btn.cancel'                => 'Cancel',
    'device.fallback'           => 'Device %n%',

    /* Main page tabs + WoL start schedules */
    'tab.devices'               => 'Devices',
    'tab.schedules'             => 'WoL starts',
    'sched.add'                 => 'Add a WoL start',
    'sched.device'              => 'Device',
    'sched.type'                => 'Repeat',
    'sched.once'                => 'Once',
    'sched.weekly'              => 'Weekly',
    'sched.date'                => 'Date',
    'sched.time'                => 'Time',
    'sched.days'                => 'Days',
    'sched.heading'             => 'Scheduled WoL starts',
    'sched.next'                => 'Next',
    'sched.disabled'            => 'disabled',
    'sched.today'               => 'today',
    'sched.tomorrow'            => 'tomorrow',
    'sched.everyday'            => 'Every day',
    'sched.every'               => 'Every',
    'sched.at'                  => 'at',
    'sched.once_on'             => 'Once on',
    'sched.enable'              => 'Enable',
    'sched.disable'             => 'Disable',
    'sched.delete'              => 'Delete',
    'sched.delete.confirm'      => 'Really delete this schedule?',
    'sched.empty'               => 'No schedules yet.',
    'sched.activity'            => 'Recent activity',
    'sched.activity.empty'      => 'No activity yet.',
    'sched.hint'                => 'The background scheduler wakes the selected devices while this server is running. Only devices with Wake-on-LAN and a MAC address are listed.',
    'sched.status.running'      => 'Scheduler running',
    'sched.status.stopped'      => 'Scheduler not running',
    'sched.server_time'         => 'Server time: %time% (%tz%)',
    'sched.warn.stopped'        => 'The background scheduler is not running. Start start-server.sh (or the system service) to run schedules.',
    'sched.no.devices'          => 'No device with Wake-on-LAN and a MAC address is configured yet.',
    'sched.result.ok'           => 'started',
    'sched.result.error'        => 'error',
    'sched.result.missed'       => 'missed',
    'sched.result.dry'          => 'test',
    'day.1'                     => 'Monday',
    'day.2'                     => 'Tuesday',
    'day.3'                     => 'Wednesday',
    'day.4'                     => 'Thursday',
    'day.5'                     => 'Friday',
    'day.6'                     => 'Saturday',
    'day.7'                     => 'Sunday',
    'msg.added'                 => 'Schedule added.',
    'msg.deleted'               => 'Schedule deleted.',
    'msg.toggled'               => 'Schedule updated.',
    'err.csrf'                  => 'The form expired. Please try again.',
    'err.action'                => 'Unknown action.',
    'err.notfound'              => 'Schedule not found.',
    'err.invalid.device'        => 'Please choose a device that supports Wake-on-LAN.',
    'err.invalid.time'          => 'Please enter a valid time.',
    'err.invalid.date'          => 'Please enter a valid date.',
    'err.invalid.past'          => 'The chosen time is already in the past.',
    'err.invalid.days'          => 'Please choose at least one day.',

    /* Settings page (settings/index.php) */
    'page.settings.title'       => 'Settings',
    'sett.tab.devices'          => 'Devices',
    'sett.tab.users'            => 'Users',
    'sett.tab.server'          => 'Server',
    'sett.tab.translation'      => 'Translation engine',
    'field.name'                => 'Name',
    'field.mac'                 => 'MAC address',
    'field.ip'                  => 'IP address',
    'field.shutdown'            => 'Can be shut down over the LAN (experimental)',
    'field.reboot'              => 'Can be rebooted over the LAN (experimental)',
    'field.wol'                 => 'Start via Wake-on-LAN',
    'field.url'                 => 'Start via web UI / URL',
    'field.url_value'           => 'Web address (URL)',
    'field.ssh_user'            => 'SSH username',
    'field.ssh_pass'            => 'SSH password',
    'field.username'            => 'Username',
    'field.password'            => 'Password',
    'field.settings_access'     => 'May open the settings page',
    'tooltip.move_up'           => 'Move up',
    'tooltip.move_down'         => 'Move down',
    'tooltip.delete'            => 'Delete',
    'btn.save.devices'          => 'Save devices',
    'btn.save.users'            => 'Save users',
    'btn.save.translation'      => 'Save translation settings',
    'btn.add'                   => 'Add',
    'msg.devices_saved'         => 'Devices saved.',
    'msg.users_saved'           => 'Users saved.',
    'msg.translation_saved'     => 'Translation settings saved.',
    'err.device_basic'          => 'A device needs a name and either the WoL data (MAC + IP) or a web address (URL).',
    'err.device_ssh'            => 'For shutdown or reboot, SSH user and SSH password are required.',
    'err.device_url'            => 'A web address is required for a device that starts via web UI/URL.',
    'err.user_basic'            => 'Every user needs a username and a password.',
    'err.one_user'              => 'There must always be at least one user.',
    'modal.device.title'        => 'Add device',
    'modal.user.title'          => 'Add user',
    'hint.device_required'      => 'Name and either MAC + IP (WoL) or a web address (URL) are required.',
    'hint.device_ssh'           => 'SSH username and SSH password are required for shutdown or reboot.',
    'hint.device_url'           => 'A web address is required for a device that starts via web UI/URL.',
    'hint.device_mode'          => 'Only one of the two may be active. If both are set, Wake-on-LAN wins and the URL is ignored.',
    'hint.user_required'        => 'Both username and password are required.',
    'hint.last_user'            => 'This is the only user – settings access is always granted.',
    /* Server tab (own web server port) */
    'server.port'               => 'Network port',
    'server.port.desc'          => 'Port of the built-in web server (start-server.sh). Default: 8090.',
    'server.port.restart'       => 'Saving restarts the server automatically and opens the page on the new port.',
    'server.port.admin'         => 'Ports below 1024 need administrator rights',
    'server.root.yes'           => 'yes, this server runs with administrator rights.',
    'server.root.no'            => 'no, use a port of 1024 or higher.',
    'server.root.unknown'       => 'unknown.',
    'server.open_new'           => 'Open the page on the new port',
    'btn.save.server'           => 'Save server settings',
    'msg.server_saved'          => 'Server settings saved. The server restarts now.',
    'msg.server_unchanged'      => 'The port is unchanged.',
    'err.port.range'            => 'Please enter a port between 1 and 65535.',
    'err.port.used'             => 'This port is already in use.',
    'err.port.root'             => 'Ports below 1024 need administrator rights.',

    /* Access tab (public network vs. local only) */
    'sett.tab.access'           => 'Access',
    'access.title'              => 'Access to the web UI',
    'access.intro'              => 'Choose whether the web UI may be opened from the network or only from this machine. Recommended for insecure networks or when you use the page as a local app.',
    'access.public.label'       => 'Public',
    'access.public.desc'        => 'All interfaces. Every client in the network can open the page.',
    'access.local.label'       => 'Local only',
    'access.local.desc'        => 'Only localhost / 127.0.0.1 may open the page.',
    'access.restart.note'       => 'After a change the built-in web server restarts automatically (binding 127.0.0.1 or 0.0.0.0). Under Apache the PHP access guard enforces the setting.',
    'access.webapp.summary'     => 'Use as a web app in the application launcher',
    'access.webapp.local.summary' => 'On the local machine',
    'access.webapp.local.step1' => 'Open the page via localhost:%port% in the browser.',
    'access.webapp.local.step2' => 'Choose "Webapps" in the application launcher.',
    'access.webapp.local.step3' => 'Add the page as a web app.',
    'access.webapp.remote.summary' => 'On a remote client',
    'access.webapp.remote.step1' => 'Enter the following in your terminal on the remote client: ssh -L %port%:localhost:%port% user@your-servers-ip',
    'access.webapp.remote.step2' => 'Open the address in the browser: localhost:%port%',
    /* Login shown / bypassed (Access tab) */
    'login.mode.title'       => 'Login',
    'login.mode.shown'       => 'Show login',
    'login.mode.shown.desc'  => 'Default. Every visit asks for the login first.',
    'login.mode.bypass'      => 'Bypass login',
    'login.mode.bypass.desc' => 'No login: dashboard AND settings open directly.',
    'login.mode.note'        => 'Only for a trusted home network - ideally together with "Local only". The users/passwords above stay saved.',

    'btn.save.access'           => 'Save access settings',
    'msg.access_saved'          => 'Access settings saved. The server restarts now.',
    'msg.access_unchanged'      => 'Nothing to change - this access mode is already active.',

    'fallback.new_device'       => 'New device',
    'fallback.new_user'         => 'New user',

    /* Translation engine tab */
    'tr.auto.label'             => 'Automatic (recommended)',
    'tr.auto.desc'              => 'Use LibreTranslate if it is available, otherwise MyMemory, then Google Cloud Translate.',
    'tr.choose'                 => 'Choose a translation service:',
    'tr.mymemory.label'         => 'Only MyMemory',
    'tr.mymemory.desc'          => 'Always use the free MyMemory web service.',
    'tr.libretranslate.label'   => 'Only LibreTranslate',
    'tr.libretranslate.desc'    => 'Always use your own LibreTranslate server.',
    'tr.google.label'           => 'Only Google Cloud Translate',
    'tr.google.desc'            => 'Always use the Google Cloud Translate web service.',
    'tr.none.label'             => 'No Translation',
    'tr.none.desc'              => 'Only english. Resource friendly and very fast.',
    'tr.url.label'              => 'LibreTranslate address (URL)',
    'tr.status.none'            => 'no auto translation active',
    'tr.status.error'           => 'Error! No service available!',
    'tr.status.auto'            => 'Currently used: %service%',
    'tr.status.reachable'       => '%service% is reachable.',
    'tr.service.libre'          => 'LibreTranslate',
    'tr.service.mymemory'       => 'MyMemory',
    'tr.service.google'         => 'Google Cloud Translate',
    'tr.help.title'             => 'Which translation service is right for you?',
    'tr.help.operation'         => 'Operation',
    'tr.help.limit'             => 'Limit',
    'tr.help.privacy'           => 'Privacy',
    'tr.help.quality'           => 'Quality',
    'tr.help.languages'         => 'Languages',
    'tr.help.operation.mymemory'    => 'External web service (runs on the Internet)',
    'tr.help.operation.libre'       => 'Self-hosted (runs on your own server / device)',
    'tr.help.operation.google'      => 'External web service (run by Google)',
    'tr.help.limit.mymemory'        => 'Anonymously about 5000 characters per day, then the page falls back to English',
    'tr.help.limit.libre'           => 'No limits',
    'tr.help.limit.google'          => 'No strict limits (same free interface as the Google Translate widget)',
    'tr.help.privacy.mymemory'      => 'The small UI texts are sent to a public service',
    'tr.help.privacy.libre'         => 'Everything stays on your own machine',
    'tr.help.privacy.google'        => 'The small UI texts go to Google servers',
    'tr.help.quality.mymemory'      => 'Good, sometimes clumsy on longer sentences',
    'tr.help.quality.libre'         => 'Good (Argos Translate), depends on the language pair',
    'tr.help.quality.google'        => 'Very good, natural translations',
    'tr.help.languages.mymemory'    => 'Almost every language in the world',
    'tr.help.languages.libre'       => 'Only the language pairs you installed',
    'tr.help.languages.google'      => 'Almost every language in the world',
    'tr.help.none.note'          => 'No Translation: the interface always stays English. No external service is contacted.',
);

/* ------------------------------------------------------------------ */
/*  German strings (maintained by hand).                               */
/* ------------------------------------------------------------------ */

$I18N_DE = array(

    'brand.tagline'             => 'Mit Open Code (KI) für die Welt gebaut',

    'noscript.1'                => 'JavaScript scheint in deinem Browser deaktiviert zu sein.',
    'noscript.2'                => 'Du musst JavaScript aktivieren, um alle Funktionen dieser Website zu nutzen.',
    'header.back'               => 'Zurück',
    'header.logout'             => 'Abmelden',

    'login.title'               => 'Anmelden',
    'login.username'            => 'Benutzername',
    'login.password'            => 'Passwort',
    'login.submit'              => 'Anmelden',
    'login.failed'              => 'Anmeldung fehlgeschlagen.',

    'page.status.title'         => 'Gerätestatus',
    'header.settings.title'     => 'Einstellungen',
    'header.theme'              => 'Farbschema wechseln',
    'status.offline'            => 'offline',
    'status.waiting'            => 'warte auf Antwort',
    'status.pinged'             => 'geweckt',
    'status.online'             => 'online',
    'status.redirected'         => 'weitergeleitet',
    'big.start'                 => 'Gerät starten',
    'big.checking'              => 'Status wird geprüft',
    'big.waiting'               => 'wartet',
    'big.running'               => 'läuft',
    'big.redirected'            => 'weitergeleitet',
    'circle.aria'               => 'Gerät starten',
    'circle.tooltip'            => 'Klick = Gerät starten',
    'card.start'                => 'starten',
    'card.running'              => 'läuft',
    'shutdown.btn'              => 'herunterfahren',
    'modal.shutdown.title'      => 'Gerät herunterfahren?',
    'modal.shutdown.msg'        => 'Möchtest du „%name%" wirklich herunterfahren?',
    'reboot.btn'                => 'Neustart',
    'modal.reboot.title'        => 'Gerät neu starten?',
    'modal.reboot.msg'          => 'Möchtest du „%name%" wirklich neu starten?',
    'btn.yes'                   => 'Ja',
    'btn.cancel'                => 'Abbrechen',
    'device.fallback'           => 'Gerät %n%',

    /* Hauptseite: Tabs + WoL-Start-Zeitpläne */
    'tab.devices'               => 'Geräte',
    'tab.schedules'             => 'WoL-Starts',
    'sched.add'                 => 'WoL-Start hinzufügen',
    'sched.device'              => 'Gerät',
    'sched.type'                => 'Wiederholung',
    'sched.once'                => 'Einmalig',
    'sched.weekly'              => 'Wöchentlich',
    'sched.date'                => 'Datum',
    'sched.time'                => 'Uhrzeit',
    'sched.days'                => 'Tage',
    'sched.heading'             => 'Geplante WoL-Starts',
    'sched.next'                => 'Nächster',
    'sched.disabled'            => 'deaktiviert',
    'sched.today'               => 'heute',
    'sched.tomorrow'            => 'morgen',
    'sched.everyday'            => 'Jeden Tag',
    'sched.every'               => 'Jeden',
    'sched.at'                  => 'um',
    'sched.once_on'             => 'Einmalig am',
    'sched.enable'              => 'Aktivieren',
    'sched.disable'             => 'Deaktivieren',
    'sched.delete'              => 'Löschen',
    'sched.delete.confirm'      => 'Diesen Zeitplan wirklich löschen?',
    'sched.empty'               => 'Noch keine Zeitpläne.',
    'sched.activity'            => 'Letzte Aktivitäten',
    'sched.activity.empty'      => 'Noch keine Aktivitäten.',
    'sched.hint'                => 'Der Hintergrund-Scheduler weckt die gewählten Geräte, solange dieser Server läuft. Es werden nur Geräte mit Wake-on-LAN und MAC-Adresse angeboten.',
    'sched.status.running'      => 'Scheduler läuft',
    'sched.status.stopped'      => 'Scheduler läuft nicht',
    'sched.server_time'         => 'Serverzeit: %time% (%tz%)',
    'sched.warn.stopped'        => 'Der Hintergrund-Scheduler läuft nicht. Starte start-server.sh (oder den Systemdienst), damit Zeitpläne ausgeführt werden.',
    'sched.no.devices'          => 'Es ist noch kein Gerät mit Wake-on-LAN und MAC-Adresse eingerichtet.',
    'sched.result.ok'           => 'gestartet',
    'sched.result.error'        => 'Fehler',
    'sched.result.missed'       => 'verpasst',
    'sched.result.dry'          => 'Test',
    'day.1'                     => 'Montag',
    'day.2'                     => 'Dienstag',
    'day.3'                     => 'Mittwoch',
    'day.4'                     => 'Donnerstag',
    'day.5'                     => 'Freitag',
    'day.6'                     => 'Samstag',
    'day.7'                     => 'Sonntag',
    'msg.added'                 => 'Zeitplan hinzugefügt.',
    'msg.deleted'               => 'Zeitplan gelöscht.',
    'msg.toggled'               => 'Zeitplan aktualisiert.',
    'err.csrf'                  => 'Das Formular ist abgelaufen. Bitte erneut versuchen.',
    'err.action'                => 'Unbekannte Aktion.',
    'err.notfound'              => 'Zeitplan nicht gefunden.',
    'err.invalid.device'        => 'Bitte ein Gerät mit Wake-on-LAN wählen.',
    'err.invalid.time'          => 'Bitte eine gültige Uhrzeit eingeben.',
    'err.invalid.date'          => 'Bitte ein gültiges Datum eingeben.',
    'err.invalid.past'          => 'Der gewählte Zeitpunkt liegt bereits in der Vergangenheit.',
    'err.invalid.days'          => 'Bitte mindestens einen Tag wählen.',

    'page.settings.title'       => 'Einstellungen',
    'sett.tab.devices'          => 'Geräte',
    'sett.tab.users'            => 'Benutzer',
    'sett.tab.server'          => 'Server',
    'sett.tab.translation'      => 'Übersetzungs-Engine',
    'field.name'                => 'Name',
    'field.mac'                 => 'MAC-Adresse',
    'field.ip'                  => 'IP-Adresse',
    'field.shutdown'            => 'Kann über das LAN heruntergefahren werden (experimentell)',
    'field.reboot'              => 'Kann über das LAN neu gestartet werden (experimentell)',
    'field.wol'                 => 'Starten per Wake-on-LAN',
    'field.url'                 => 'Starten über Web-UI / URL',
    'field.url_value'           => 'Webadresse (URL)',
    'field.ssh_user'            => 'SSH-Benutzername',
    'field.ssh_pass'            => 'SSH-Passwort',
    'field.username'            => 'Benutzername',
    'field.password'            => 'Passwort',
    'field.settings_access'     => 'Darf die Settings-Seite öffnen',
    'tooltip.move_up'           => 'Nach oben',
    'tooltip.move_down'         => 'Nach unten',
    'tooltip.delete'            => 'Löschen',
    'btn.save.devices'          => 'Geräte speichern',
    'btn.save.users'            => 'Benutzer speichern',
    'btn.save.translation'      => 'Übersetzungseinstellungen speichern',
    'btn.add'                   => 'Hinzufügen',
    'msg.devices_saved'         => 'Geräte gespeichert.',
    'msg.users_saved'           => 'Benutzer gespeichert.',
    'msg.translation_saved'     => 'Übersetzungseinstellungen gespeichert.',
    'err.device_basic'          => 'Ein Gerät braucht einen Namen und entweder die WoL-Daten (MAC + IP) oder eine Webadresse (URL).',
    'err.device_ssh'            => 'Für Herunterfahren oder Neustart sind SSH-Benutzername und SSH-Passwort nötig.',
    'err.device_url'            => 'Für ein über Web-UI/URL gestartetes Gerät ist eine Webadresse Pflicht.',
    'err.user_basic'            => 'Jeder Benutzer braucht einen Benutzernamen und ein Passwort.',
    'err.one_user'              => 'Es muss immer mindestens ein Benutzer vorhanden sein.',
    'modal.device.title'        => 'Gerät hinzufügen',
    'modal.user.title'          => 'Benutzer hinzufügen',
    'hint.device_required'      => 'Name und entweder MAC + IP (WoL) oder eine Webadresse (URL) sind Pflichtfelder.',
    'hint.device_ssh'           => 'Für Herunterfahren oder Neustart sind SSH-Benutzername und SSH-Passwort nötig.',
    'hint.device_url'           => 'Für ein über Web-UI/URL gestartetes Gerät ist eine Webadresse Pflicht.',
    'hint.device_mode'          => 'Nur eines von beiden darf aktiv sein. Stehen beide, gewinnt WoL und die URL wird ignoriert.',
    'hint.user_required'        => 'Benutzername und Passwort sind beide Pflichtfelder.',
    'hint.last_user'            => 'Dies ist der einzige Benutzer – Settings-Zugriff ist immer erlaubt.',
    /* Server-Tab (Port des eigenen Webservers) */
    'server.port'               => 'Netzwerk-Port',
    'server.port.desc'          => 'Port des eingebauten Webservers (start-server.sh). Standard: 8090.',
    'server.port.restart'       => 'Beim Speichern startet der Server neu und die Seite öffnet sich auf dem neuen Port.',
    'server.port.admin'         => 'Ports unter 1024 brauchen Administrator-Rechte',
    'server.root.yes'           => 'ja, dieser Server läuft mit Administrator-Rechten.',
    'server.root.no'            => 'nein, benutze einen Port ab 1024.',
    'server.root.unknown'       => 'unbekannt.',
    'server.open_new'           => 'Seite auf dem neuen Port öffnen',
    'btn.save.server'           => 'Servereinstellungen speichern',
    'msg.server_saved'          => 'Servereinstellungen gespeichert. Der Server startet jetzt neu.',
    'msg.server_unchanged'      => 'Der Port ist unverändert.',
    'err.port.range'            => 'Bitte einen Port zwischen 1 und 65535 eingeben.',
    'err.port.used'             => 'Dieser Port ist schon belegt.',
    'err.port.root'             => 'Ports unter 1024 brauchen Administrator-Rechte.',

    /* Zugriffs-Tab (öffentliches Netz vs. nur lokal) */
    'sett.tab.access'           => 'Zugriff',
    'access.title'              => 'Zugriff auf das Web-UI',
    'access.intro'              => 'Wähle, ob das Web-UI aus dem Netzwerk oder nur von diesem Rechner aus geöffnet werden darf. Empfohlen für unsichere Netze oder wenn du die Seite als lokale App nutzt.',
    'access.public.label'       => 'Öffentlich',
    'access.public.desc'        => 'Alle Interfaces. Jeder Client im Netzwerk kann die Seite öffnen.',
    'access.local.label'       => 'Nur lokal',
    'access.local.desc'        => 'Nur localhost / 127.0.0.1 darf die Seite öffnen.',
    'access.restart.note'       => 'Nach einer Änderung startet der eingebaute Webserver automatisch neu (Bindung 127.0.0.1 bzw. 0.0.0.0). Unter Apache setzt der PHP-Zugriffsschutz die Einstellung durch.',
    'access.webapp.summary'     => 'Als Web-App im Appstarter nutzen',
    'access.webapp.local.summary' => 'Auf dem lokalen Rechner',
    'access.webapp.local.step1' => 'Seite via localhost:%port% im Browser öffnen.',
    'access.webapp.local.step2' => 'Im Appstarter „Webapps“ wählen.',
    'access.webapp.local.step3' => 'Seite als Webapp hinzufügen.',
    'access.webapp.remote.summary' => 'Auf entferntem Client',
    'access.webapp.remote.step1' => 'Gebe folgendes in dein Terminal im entfernten Client ein: ssh -L %port%:localhost:%port% user@your-servers-ip',
    'access.webapp.remote.step2' => 'Adresse im Browser öffnen: localhost:%port%',
    /* Login anzeigen / umgehen (Zugriffs-Tab) */
    'login.mode.title'       => 'Anmeldung',
    'login.mode.shown'       => 'Anmeldung anzeigen',
    'login.mode.shown.desc'  => 'Standard. Jeder Besuch fragt zuerst nach der Anmeldung.',
    'login.mode.bypass'      => 'Anmeldung umgehen',
    'login.mode.bypass.desc' => 'Keine Anmeldung: Dashboard UND Einstellungen öffnen direkt.',
    'login.mode.note'        => 'Nur für ein vertrautes Heimnetz – idealerweise zusammen mit „Nur lokal“. Die Benutzer/Passwörter oben bleiben gespeichert.',

    'btn.save.access'           => 'Zugriffseinstellungen speichern',
    'msg.access_saved'          => 'Zugriffseinstellungen gespeichert. Der Server startet jetzt neu.',
    'msg.access_unchanged'      => 'Nichts zu ändern – dieser Zugriffsmodus ist bereits aktiv.',

    'fallback.new_device'       => 'Neues Gerät',
    'fallback.new_user'         => 'Neuer Benutzer',

    'tr.auto.label'             => 'Automatisch (empfohlen)',
    'tr.auto.desc'              => 'LibreTranslate nutzen, falls verfügbar, sonst MyMemory, dann Google Cloud Translate.',
    'tr.choose'                 => 'Übersetzungsdienst wählen:',
    'tr.mymemory.label'         => 'Nur MyMemory',
    'tr.mymemory.desc'          => 'Immer den kostenlosen MyMemory-Webdienst nutzen.',
    'tr.libretranslate.label'   => 'Nur LibreTranslate',
    'tr.libretranslate.desc'    => 'Immer den eigenen LibreTranslate-Server nutzen.',
    'tr.google.label'           => 'Nur Google Cloud Translate',
    'tr.google.desc'            => 'Immer den Google-Cloud-Translate-Webdienst nutzen.',
    'tr.none.label'             => 'Keine Übersetzung',
    'tr.none.desc'              => 'Nur Englisch. Ressourcenschonend und sehr schnell.',
    'tr.url.label'              => 'LibreTranslate-Adresse (URL)',
    'tr.status.none'            => 'keine automatische Übersetzung aktiv',
    'tr.status.error'           => 'Fehler! Kein Dienst verfügbar!',
    'tr.status.auto'            => 'Aktuell genutzt: %service%',
    'tr.status.reachable'       => '%service% ist erreichbar.',
    'tr.service.libre'          => 'LibreTranslate',
    'tr.service.mymemory'       => 'MyMemory',
    'tr.service.google'         => 'Google Cloud Translate',
    'tr.help.title'             => 'Welcher Übersetzungsdienst passt zu dir?',
    'tr.help.operation'         => 'Betrieb',
    'tr.help.limit'             => 'Limit',
    'tr.help.privacy'           => 'Datenschutz',
    'tr.help.quality'           => 'Qualität',
    'tr.help.languages'         => 'Anzahl Sprachen',
    'tr.help.operation.mymemory'   => 'Externer Webdienst (läuft im Internet)',
    'tr.help.operation.libre'      => 'Selbst betrieben (läuft auf deinem eigenen Server / Gerät)',
    'tr.help.operation.google'     => 'Externer Webdienst (läuft bei Google)',
    'tr.help.limit.mymemory'       => 'Anonym ca. 5000 Zeichen pro Tag, danach fällt die Seite auf Englisch zurück',
    'tr.help.limit.libre'          => 'Keine Limits',
    'tr.help.limit.google'         => 'Keine strengen Limits (gleiche freie Schnittstelle wie das Google-Translate-Widget)',
    'tr.help.privacy.mymemory'     => 'Die kleinen UI-Texte werden an einen öffentlichen Dienst gesendet',
    'tr.help.privacy.libre'        => 'Alles bleibt auf deiner eigenen Maschine',
    'tr.help.privacy.google'       => 'Die kleinen UI-Texte gehen an Google-Server',
    'tr.help.quality.mymemory'     => 'Gut, bei längeren Sätzen manchmal holprig',
    'tr.help.quality.libre'        => 'Gut (Argos Translate), abhängig vom Sprachpaar',
    'tr.help.quality.google'       => 'Sehr gut, natürliche Übersetzungen',
    'tr.help.languages.mymemory'   => 'Fast jede Sprache der Welt',
    'tr.help.languages.libre'      => 'Nur die Sprachpaare, die du installiert hast',
'tr.help.languages.google'      => 'Fast jede Sprache der Welt',
    'tr.help.none.note'          => 'Keine Übersetzung: Die Oberfläche bleibt englisch. Es wird kein externer Dienst kontaktiert.',
);

/* ------------------------------------------------------------------ */
/*  Language detection (from the browser's "Accept-Language" header).  */
/* ------------------------------------------------------------------ */

function i18n_lang() {
    $header = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
    if ($header === '') { return 'en'; }

    $best   = 'en';
    $bestQ  = 0.0;

    foreach (explode(',', $header) as $part) {
        $part = trim($part);
        if ($part === '') { continue; }

        $bits = explode(';', $part);
        $tag  = strtolower(trim($bits[0]));
        $q    = 1.0;

        if (isset($bits[1])) {
            $qbit = trim($bits[1]);
            if (stripos($qbit, 'q=') === 0) {
                $q = floatval(substr($qbit, 2));
            }
        }
        if ($tag === '*') { continue; }

        /* Reduce "de-DE", "pt-BR", ... to the main language ("de", "pt"). */
        $lang = (strlen($tag) >= 2) ? substr($tag, 0, 2) : $tag;

        if ($q > $bestQ) { $bestQ = $q; $best = $lang; }
    }

    return ($best !== '') ? $best : 'en';
}

/* ------------------------------------------------------------------ */
/*  Translation engine selection (from the settings page).             */
/* ------------------------------------------------------------------ */

/* $reload = true re-reads the config file and refreshes the cache. The
   settings page calls this right after it saved a new engine, so the page
   shows the freshly saved value immediately (not a cached old one). */
function i18n_translation_config($reload = false) {
    static $cfg = null;
    if ($cfg !== null && !$reload) { return $cfg; }

    $engine = 'auto';
    $url    = '';
    $file   = __DIR__ . '/../../settings/translation-config.php';

    if (file_exists($file)) {
        include $file;

        if (isset($TRANSLATION_ENGINE) && in_array($TRANSLATION_ENGINE, array('auto', 'none', 'mymemory', 'libretranslate', 'google'), true)) {
            $engine = $TRANSLATION_ENGINE;
        }
        if (isset($LIBRETRANSLATE_URL)) {
            $url = trim((string)$LIBRETRANSLATE_URL);
        }
    }

    $cfg = array('engine' => $engine, 'url' => $url);
    return $cfg;
}

/* Returns a usable URL with a scheme ("http://" is added if missing). */
function i18n_full_url($url) {
    $url = trim((string)$url);
    if ($url === '') { return ''; }
    if (stripos($url, '://') === false) { $url = 'http://' . $url; }
    return rtrim($url, '/');
}

/* The current host is pre-filled as the default LibreTranslate address */
/* (the common setup: LibreTranslate and this page run on the same box). */
function i18n_default_lt_url() {
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    /* Strip a possible port like ":8080" from the host. */
    $host = preg_replace('/:\d+$/', '', $host);
    return 'http://' . $host . ':5000';
}

/* Is LibreTranslate reachable? The check result is cached in the session */
/* for a few minutes so it is not run on every single page view. */
function i18n_lt_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_lt_ok']) ? $_SESSION['i18n_lt_ok'] : null;
    /* "OK" stays cached 30 minutes (the check is slow when the service
       throttles); a FAILURE is re-checked after only 2 minutes, so a
       temporary spike is not reported as an ongoing outage for long
       (the "no service available" message). */
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 20;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $cfg = i18n_translation_config();
    $url = i18n_full_url($cfg['url']);
    if ($url === '') { $url = 'http://localhost:5000'; }

    /* LibreTranslate answers on "/languages" with a JSON list. */
    $res  = i18n_http_get($url . '/languages');
    $ok   = false;
    if ($res['ok']) {
        $j = json_decode($res['body'], true);
        $ok = is_array($j);
    }

    $_SESSION['i18n_lt_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is MyMemory reachable? Same caching trick: a tiny real query also proves
   that the service really answers. Result is cached in the session. */
function i18n_mymemory_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_mm_ok']) ? $_SESSION['i18n_mm_ok'] : null;
    /* "OK" stays cached 30 minutes (the check is slow when the service
       throttles); a FAILURE is re-checked after only 2 minutes, so a
       temporary spike is not reported as an ongoing outage for long
       (the "no service available" message). */
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 20;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $url = 'https://api.mymemory.translated.net/get?q=Hello&langpair=en|de';
    $res = i18n_http_get($url);
    $ok  = false;
    if ($res['ok']) {
        $j  = json_decode($res['body'], true);
        $ok = isset($j['responseData']['translatedText']);
    }

    $_SESSION['i18n_mm_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is Google Cloud Translate reachable? Cache in the session like the
   other two checks. A tiny query also proves the endpoint really works. */
function i18n_google_available() {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $now   = time();
    $c     = isset($_SESSION['i18n_gg_ok']) ? $_SESSION['i18n_gg_ok'] : null;
    /* "OK" stays cached 30 minutes (the check is slow when the service
       throttles); a FAILURE is re-checked after only 2 minutes, so a
       temporary spike is not reported as an ongoing outage for long
       (the "no service available" message). */
    $ttl   = ($c && !empty($c['ok'])) ? 1800 : 20;
    if ($c && ($now - $c['t']) < $ttl) {
        return !empty($c['ok']);
    }

    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&sl=en&tl=de&dt=t&q=Hello';
    $res = i18n_http_get($url);
    $ok  = false;
    if ($res['ok']) {
        $j  = json_decode($res['body'], true);
        $ok = is_array($j) && isset($j[0][0][0]);
    }

    $_SESSION['i18n_gg_ok'] = array('t' => $now, 'ok' => $ok);
    return $ok;
}

/* Is a single engine reachable? Central helper used by the status bar. */
function i18n_service_reachable($svc) {
    if ($svc === 'libretranslate') { return i18n_lt_available(); }
    if ($svc === 'mymemory')       { return i18n_mymemory_available(); }
    if ($svc === 'google')         { return i18n_google_available(); }
    return false;
}

/* Status for the translation-tab status bar:
     mode    – the configured engine (auto / libretranslate / mymemory /
               google / none)
     service – which service is currently in use (null on error / none)
     error   – true when no service is available and the page falls back
               to English                                           */
function i18n_service_status() {
    $cfg   = i18n_translation_config();
    $mode  = $cfg['engine'];

    /* "No Translation": nothing is active. */
    if ($mode === 'none') {
        return array('mode' => 'none', 'service' => null, 'error' => false);
    }

    /* "Automatic": show the first reachable service of the fallback chain. */
    if ($mode === 'auto') {
        foreach (array('libretranslate', 'mymemory', 'google') as $svc) {
            if (i18n_service_reachable($svc)) {
                return array('mode' => 'auto', 'service' => $svc, 'error' => false);
            }
        }
        return array('mode' => 'auto', 'service' => null, 'error' => true);
    }

    /* Fixed mode: show whether exactly THIS service is reachable. */
    $ok = i18n_service_reachable($mode);
    return array('mode' => $mode, 'service' => $ok ? $mode : null, 'error' => !$ok);
}

/* Decides which engine to use for the automatic translations. */
function i18n_detect_engine() {
    $cfg = i18n_translation_config();

    if ($cfg['engine'] === 'none')          { return 'none'; }
    if ($cfg['engine'] === 'mymemory')      { return 'mymemory'; }
    if ($cfg['engine'] === 'libretranslate'){ return 'libretranslate'; }
    if ($cfg['engine'] === 'google')        { return 'google'; }

    /* "auto" (default): LibreTranslate if reachable, otherwise MyMemory.
       If none of the engines can be reached, the pages automatically fall
       back to "none" (English only – see i18n_translate_one + i18n_strings). */
    return i18n_lt_available() ? 'libretranslate' : 'mymemory';
}

/* ------------------------------------------------------------------ */
/*  Small HTTP helpers (try cURL, fall back to file_get_contents).     */
/* ------------------------------------------------------------------ */

function i18n_http_get($url) {
    /* One retry on failure (standard fix 2026-11-28, first applied in
       Open Code Contingent; applied here during the 2026-12-31 test
       round): single DNS hiccups of MyMemory made one failed request
       look like a complete outage. A failed GET is repeated once
       after ~150 ms - two attempts in total. */
    $res = i18n_http_get_once($url);
    if (!empty($res['ok'])) { return $res; }
    usleep(150000);
    return i18n_http_get_once($url);
}

function i18n_http_get_once($url) {
    $opts = array(
        /* A browser-like user agent: some services answer politely only to
           a recognisable client (Google returns HTTP 429 to curl without
           one, even from browsers it stays stricter). */
        'user_agent'  => 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/128.0',
        /* 20 sec per request. MyMemory is fast when it wants to be, but it
           also throttles and then needs 15 sec and more – a shorter limit
           cuts the answer off and wrongly reports "no service available".
           A dead service fails fast via the 3 sec connect timeout, and
           failures are re-checked after just 20 seconds (see the
           *_available functions). */
        'timeout'     => 20,
    );
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $opts['timeout'],
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => $opts['user_agent'],
        ));
        $body    = curl_exec($ch);
        $status  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err     = curl_error($ch);
        curl_close($ch);
        return array('ok' => ($err === '' && $status >= 200 && $status < 300), 'body' => $body === false ? '' : $body);
    }

    $ctx = stream_context_create(array('http' => array(
        'method'        => 'GET',
        'header'        => 'User-Agent: ' . $opts['user_agent'] . "\r\n",
        'timeout'       => $opts['timeout'],
        'ignore_errors' => true,
    )));
    $body = @file_get_contents($url, false, $ctx);
    return array('ok'  => ($body !== false),
                 'body'=> ($body === false ? '' : $body));
}

function i18n_http_post_json($url, $payload) {
    $data = json_encode($payload);
    $ua   = 'Mozilla/5.0 (X11; Linux x86_64) Gecko/20100101 Firefox/128.0';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => $ua,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $data,
            CURLOPT_HTTPHEADER     => array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($data),
            ),
        ));
        $body   = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);
        curl_close($ch);
        return array('ok' => ($err === '' && $status >= 200 && $status < 300), 'body' => $body === false ? '' : $body);
    }

    $ctx = stream_context_create(array('http' => array(
        'method'        => 'POST',
        'header'        => "Content-Type: application/json\r\nUser-Agent: " . $ua . "\r\nContent-Length: " . strlen($data) . "\r\n",
        'content'       => $data,
        'timeout'       => 8,
        'ignore_errors' => true,
    )));
    $body = @file_get_contents($url, false, $ctx);
    return array('ok'  => ($body !== false),
                 'body'=> ($body === false ? '' : $body));
}

/* ------------------------------------------------------------------ */
/*  The two translation engines.                                       */
/*  (Always from English "en" into the target language.)               */
/* ------------------------------------------------------------------ */

function i18n_translate_libretranslate($text, $target, $ltUrl) {
    $res = i18n_http_post_json($ltUrl . '/translate', array(
        'q'      => $text,
        'source' => 'en',
        'target' => $target,
        'format' => 'text',
    ));
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    if (isset($j['translatedText']) && $j['translatedText'] !== '') {
        return (string)$j['translatedText'];
    }
    return null;
}

function i18n_translate_mymemory($text, $target) {
    $url  = 'https://api.mymemory.translated.net/get'
          . '?q='  . rawurlencode($text)
          . '&langpair=en|' . rawurlencode($target);
    $res = i18n_http_get($url);
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    /* MyMemory says "no result / limit reached": responseData is missing. */
    if (isset($j['responseData']['translatedText'])) {
        $t = trim((string)$j['responseData']['translatedText']);
        if ($t !== '') { return $t; }
    }
    return null;
}

/* Google Cloud Translate as the LAST fallback. It uses the same free
   interface as the Google Translate widget (no account, no API key). */
function i18n_translate_google($text, $target) {
    $url  = 'https://translate.googleapis.com/translate_a/single'
          . '?client=gtx&sl=en&tl=' . rawurlencode($target)
          . '&dt=t&q=' . rawurlencode($text);
    $res = i18n_http_get($url);
    if (!$res['ok']) { return null; }

    $j = json_decode($res['body'], true);
    /* The answer is nested: [[ ["translated", "original", ...], ... ], ... ]. */
    if (isset($j[0][0][0])) {
        $t = trim((string)$j[0][0][0]);
        if ($t !== '') { return $t; }
    }
    return null;
}

/* One text through the currently selected engine. */
/* Fallback chain so a translation almost always gets through:
   LibreTranslate -> MyMemory -> Google Cloud Translate.
   (MyMemory not available -> Google; see scripts/autotranslate/i18n.php.) */
function i18n_translate_one($text, $target) {
    $engine = i18n_detect_engine();
    $cfg    = i18n_translation_config();

    /* "No Translation": nothing to translate – the caller uses the English
       table directly (see i18n_strings). This is also the automatic fallback
       when every engine above failed. */
    if ($engine === 'none') { return null; }

    if ($engine === 'libretranslate') {
        $ltUrl = i18n_full_url($cfg['url']);
        if ($ltUrl === '') { $ltUrl = 'http://localhost:5000'; }
        $one = i18n_translate_libretranslate($text, $target, $ltUrl);
        if ($one !== null) { return $one; }
    }

    if ($engine !== 'google') {
        $one = i18n_translate_mymemory($text, $target);
        if ($one !== null) { return $one; }
    }

    return i18n_translate_google($text, $target);
}

/* ------------------------------------------------------------------ */
/*  Caching: one PHP file per language in "i18n-cache/".               */
/* ------------------------------------------------------------------ */

function i18n_cache_path($lang) {
    return __DIR__ . '/i18n-cache/' . preg_replace('/[^a-z0-9]/', '', $lang) . '.php';
}

function i18n_cache_write($lang, $strings) {
    $dir  = __DIR__ . '/i18n-cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $php  = "<?php\n/* Made with Open Code (AI) for the world - translation cache ($lang). */\nreturn " . var_export($strings, true) . ";\n";
    return @file_put_contents(i18n_cache_path($lang), $php, LOCK_EX) !== false;
}

/* ------------------------------------------------------------------ */
/*  The main lookup: return the translated table for the current page. */
/* ------------------------------------------------------------------ */

function i18n_strings() {
    static $cache = null;
    if ($cache !== null) { return $cache; }

    global $I18N_EN, $I18N_DE;

    $lang = i18n_lang();

    if ($lang === 'en') { return $cache = $I18N_EN; }
    if ($lang === 'de') { return $cache = $I18N_DE; }

    /* "No Translation" selected -> English only (fast, no external service).
       The same happens automatically in "auto" mode once every engine fails
       (the 3-failure rule below returns the English table = "none"). */
    if (i18n_detect_engine() === 'none') { return $cache = $I18N_EN; }

    /* 1st choice: a cached translation (if it already exists). */
    $path = i18n_cache_path($lang);
    if (file_exists($path)) {
        $loc = include $path;
        if (is_array($loc)) { return $cache = $loc; }
    }

    /* 2nd choice: translate all strings now (once per language). */
    $translated = array();
    $failures   = 0;
    foreach ($I18N_EN as $key => $enText) {
        $one = i18n_translate_one($enText, $lang);
        if ($one === null) {
            /* Give up early after a few failures -> English fallback. */
            $failures++;
            if ($failures >= 3) { return $cache = $I18N_EN; }
            $translated[$key] = $enText;
            continue;
        }
        $translated[$key] = $one;
    }

    i18n_cache_write($lang, $translated);
    return $cache = $translated;
}

/* The short translation helper used everywhere in the pages.          */
function t($key, $args = array()) {
    global $I18N_EN;
    $s = i18n_strings();

    $value = isset($s[$key]) ? $s[$key]
           : (isset($I18N_EN[$key]) ? $I18N_EN[$key] : $key);

    if (!empty($args)) {
        $value = strtr($value, $args);
    }
    return $value;
}

/* Returns the current language for the <html lang="..."> attribute.    */
function i18n_html_lang() {
    return i18n_lang();
}