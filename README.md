# WoL

Made with Open Code (AI) for the world

> **Status: Early Alpha, Testing needed, Bug reports welcome, Commits appreciated**


*This Program has* **NO COPYRIGHT** *protection and is* **FREE TO USE** *for*
*everyone!*
*Feel free to use it however you want!*

*But think of: Supporting* **this original** *and committing code to it for*
*making it better will make* **EVERYBODY** *profit.*
*To copy and improve this program just for yourself is fine too but egoistic.*



This project brings a beginner friendly easy to use wake on lan server to the world!
It has a full web GUI and a LOT of features:
- It shows the live status of your devices.
- It brings an experimental shutdown and reboot function for Linux servers that give you ssh access.
- It has a functionality for scheduled starts via wake on lan!
- You can use it on your own PC locally as a local only web app or on a local web server from within your complete home network.

You can even copy and backup your server or your device settings in a very easy way!




> This project is kept
> deliberately minimal: a status page, one example device and the login.
> Everything else was removed.
>
> The status page can show **two layouts**: with a single device it shows
> one big start circle; as soon as you add more devices in
> `settings/device_config.php`, it automatically switches to one card per device.
>
> **Modular structure:** The status page lives in the `WoL/` subdirectory.
> The `index.html` at the project root is a simple redirect to `WoL/index.php`.
> This allows combining multiple projects side by side – you can replace the
> redirect with your own overview page or adjust the target as needed.

## The "Made with Open Code (AI)" standard

This project belongs to a family of projects that are all released
**for the world**: made with **Open Code (AI)** and **@FriendlyHacker**
as co-author (a synonym). Every project in this family follows the same
self-imposed standard – identical layout, base styles, script and structure
rules. That is why they are **modular**: they can be combined with each other
at any time and without much effort, for example by copying single files,
styles or whole pages from one project into another.

## What this is about

- **Status page** (`WoL/index.php`, title "Device state"): it polls the devices
  and shows each one as `ONLINE`, `OFFLINE`, `WOKEN` or `waiting for
  response`. With one device it shows a big circle, with several devices one
  card per device.
- **Wake button** per device: one click sends a Wake-on-LAN magic packet.
- **Scheduled starts** (second tab): schedule a device once or weekly. The
  background scheduler in `start-server.sh` checks every 20 seconds and sends
  the magic packet at the configured time; the tab also shows the last
  activities.
- **Shutdown** (optional): if a device has `shutdown_on_lan` + `ssh_user`
  set, its card shows the green "running" button while online. Only while
  the mouse hovers over the button (or it has the focus), it turns into
  the red "shutdown" button – it asks for confirmation and then shuts the
  device down via SSH.
- **Login** via PHP session: `scripts/login.php` (login),
  `scripts/logout.php` (logout), `scripts/php-auth.php` (protection).
- **Two permissions**: every user can log in and see the status page; only
  users with the **settings permission** (checkbox per user in the settings
  page) may open the settings page.
- **Settings page** (`settings/index.php`): own page, protected by the
  login. Manage your devices and login users through the UI; the **Server**
  tab sets the network port of the project's own web server.
- **Own web server** (`start-server.sh` + `router.php` at the project root):
  runs WITHOUT Apache on the built-in PHP server, port **8090** by default
  (change it on the settings page, "Server" tab - the server then restarts
  automatically). Running via Apache (web root `/var/www/html`) stays fully
  supported.
- **Automatic language**: the whole UI follows the browser's language.
  English and German are built in; every other language is translated on
  the fly (`scripts/autotranslate/` – see below). You can choose the
  translation service in the settings page (LibreTranslate / MyMemory /
  Google) or **switch to "No Translation"** to keep everything in English
  (fastest, no external service is contacted). In "Automatic" mode the
  LibreTranslate address field is shown too, so you can point it at your
  own server.
- **One single file to customize**: `settings/device_config.php` (or use the
  settings page).

## Quick start

1. Put the folder on a web server with PHP (e.g. under `/var/www/html`).
2. Enter the name, MAC and IP of your device in `settings/device_config.php`
   (or use the settings page: `settings/index.php` after logging in).
3. **Change** the default login `admin` / `admin` in
   `settings/php-auth-config.php` (see security notes).
4. Open `index.html` in the browser (redirects to `WoL/index.php`) and log in.
   (Alternative: run `./start-server.sh` and open `http://<machine>:8090/`.)

## Dependencies

- **PHP** with the modules **`php-mbstring`** and **`php-mysql`** (plus
  `php-curl` for the translation engines) - `php-cli` is enough for the
  built-in web server.
- **`sshpass`** must be installed on the PC/server running the app: the
  shutdown/reboot functions reach the devices via SSH and pass the
  password to `ssh` through sshpass. Without it those SSH functions
  cannot work. The system packages below pull it in automatically.
- Optional, for diagnostics: **`etherwake`**. If a device does not wake
  up, send the same MAC manually
  (`sudo etherwake -i <interface> AA:BB:CC:DD:EE:FF`) to see whether the
  problem is the magic packet itself or the app.

## Install as a Linux system package

Ready-made packages live in `packages/` (Debian/Ubuntu `.deb`, Fedora `.rpm`
and Arch `.tar.zst`, including ARM64 `.deb` builds). They install the app to
`/opt/wol-server`, keep the configuration in `/etc/wol-server`, keep schedules
and logs in `/var/lib/wol-server`, and run web server + scheduler as the
`wol-server.service` systemd service.

```bash
sudo apt install "./WoL_Debian.deb"       # Debian / Ubuntu
sudo dnf install "./WoL_Fedora.rpm"       # Fedora
sudo pacman -U "./WoL_Arch.tar.zst"       # Arch
sudo systemctl status wol-server
```

The service starts automatically at boot. Settings, users and devices remain
editable in the web UI and are stored in `/etc/wol-server`.

## Structure (overview)

| File / folder                 | Purpose                                                                   |
| ----------------------------- | ------------------------------------------------------------------------- |
| `index.html`                  | **Redirect** to the status page in `WoL/`.                                |
| `start-server.sh`             | Starts the project's own web server (built-in PHP server) on the port from the settings. |
| `router.php`                  | Blocks the private `data/` folder for the built-in server.                |
| `data/`                       | Schedule data, activity log, scheduler heartbeat and restart requests (blocked from web access). |
| `WoL/index.php`               | Status page with the tabs "Devices" and "Scheduled starts": polls the devices, shows their state and manages the schedules. |
| `WoL/scripts/scheduler.php`   | Background scheduler started once by `start-server.sh` (checks due schedules every 20 seconds). |
| `WoL/scripts/lib.php`         | Shared schedule storage, due detection, heartbeat and activity log.       |
| `WoL/scripts/wol-send.php`    | Sends the Wake-on-LAN magic packet.                                       |
| `settings/index.php`          | Settings page: manage devices, login users and the server port through the UI. |
| `settings/device_config.php`  | Here you enter the devices (name, MAC, IP, shutdown settings).            |
| `settings/php-auth-config.php`| Usernames + passwords for the login + the settings permission list.     |
| `settings/server-config.php`  | Network port of the own web server (written by the "Server" tab).         |
| `scripts/php-auth.php`        | The protection module that secures the pages against unauthorized access. |
| `scripts/login.php`           | Login page.                                                               |
| `scripts/logout.php`          | Logout (ends the session).                                                |
| `scripts/devices.php`         | Returns the device list as JSON (for the status page).                    |
| `scripts/device_status.php`   | Polls a device and reports whether it is online.                          |
| `scripts/startup.php`         | Starts (WoL) or shuts down (SSH) a device.                                |
| `scripts/autotranslate/`      | Automatic language: `i18n.php` (translation strings + services) and the translation cache (`i18n-cache/`). |
| `systemdata/php-info.php`     | PHP info (tests only) – more below.                                       |
| `scripts/startup.py`          | Old Python tool for manual tests – more below.                            |
| `systemdata/css/`             | All styles. One file to know: `base.layout.css` loads everything (layout, text, colors, dark/light design, responsive) and also imports `settings.css` for the settings page. |
| `systemdata/images/`          | Favicon, the toggle images (moon/sun) and the gear icon.                  |

## Add a device (example)

`settings/device_config.php` ships with an example device:

```php
1 => array(
    'name' => 'My Device',
    'mac'  => 'AA:BB:CC:DD:EE:FF',
    'ip'   => '192.168.0.100',
    'shutdown_on_lan' => false,
    'ssh_user'        => '',
    'ssh_pass'        => '',
),
```

Replace the placeholders with the real data of your device. Add more
devices with `2 => array(...)`, `3 => array(...)` and so on.

**Layout switch:** as soon as there are **two or more** devices in the list,
the page automatically changes from the big circle to a card list with one
card per device (name, state and start button). Each card shows its own
state and has its own start button.

**Shutdown (optional):** to enable the remote shutdown of a device, set
`shutdown_on_lan` to `true` and fill in `ssh_user` (and `ssh_pass` if your
SSH needs a password). While such a device is online, its button shows the
green "**running**" state. Only while the mouse hovers over the button (or
it has the focus) it turns into the red "**shutdown**" button. A click asks
for confirmation first and then sends `shutdown -h now` via SSH. Next to the
big circle (single device) the red shutdown button is always visible. With
`shutdown_on_lan` set to `false`, an online device shows "**running**" and
can only be woken, not shut down.

Note: `shutdown_on_lan` is `false` in the example. Set it to `true` and add
`ssh_user` / `ssh_pass` to enable the shutdown function for that device.

## Two files to tinker with (or delete)

`systemdata/php-info.php` and `scripts/startup.py` are **not** needed by the
status page and are also not linked from any page. They are only there for
testing and manual work. Use them or simply delete them.

### `systemdata/php-info.php` – the PHP diagnostics page

- **What it is:** A small extra that calls PHP's built-in `phpinfo()`
  function. It shows ALL settings of your PHP server on one page (version,
  modules, paths, ...).
- **What it is good for:** If something does not work, this is the first
  place to look: Is PHP running at all? Which version is installed? Is the
  `sockets` module present? (Tests only – do not put it on a public server.)
- **How to open it:** call `systemdata/php-info.php` in the browser. Just like
  the status page it is protected by the login.

### `scripts/startup.py` – the command line tool

- **What it is:** A small Python script from the early days of the project.
  It sends a Wake-on-LAN magic packet directly from the command line.
- **What it is good for:** Manual testing when PHP is not running, or when
  you want to wake a device without the web page.
- **Note:** The status page does **not** use this script anymore – it sends
  the magic packet itself via PHP. If you do not need the script, just
  delete it.
- **Credit:** The template for this script comes from the YouTube channel
  **@Apfelcast** (thank you!):
  https://www.youtube.com/watch?v=TsPg7UEmrZk&list=PLpGiiH-2O3_FRVT8oo3VcFFYU9ce9z1Gn&index=20&pp=iAQBsAgC

## Security notes

- **Change the default login for sure**: `settings/php-auth-config.php`
  contains the user `admin` with the password `admin` (standard login per project norm). Change the password
  there in `$AUTH_USERS` (or in the settings page), then reload immediately
  (works without a restart).
- **Two permissions**: users listed in `$AUTH_SETTINGS_USERS` may also open
  the settings page. Everything is editable in the settings page (users tab)
  through the checkbox "May open the settings page". A user who is NOT in
  that list is sent back to the status page when trying to open the settings.
- **Last user protection**: if only ONE user remains in the list, that user
  ALWAYS gets the settings access automatically (checkbox is fixed) – so the
  settings can never be locked out completely.
- **Note:** rights are stored in the session at login time. If you change a
  user's permission, that user needs to log in again for it to take effect.
- The passwords are stored as plain text in the file. The file does not
  belong on a publicly accessible drive and not in a shared repository.
- `systemdata/php-info.php` shows detailed server info. Handy for testing,
  better remove it from the server for public access.

## License

This project is released under **CC0 1.0 Universal** – no copyright, free
of charge (see file `LICENSE`).

**Co-author:** @FriendlyHacker (a synonym). Created together with
Open Code (AI) for the world – no copyright reservations on our part.

Made with Open Code (AI) for the world.
