# Made with Open Code (AI) for the world
# Shared post-install and service helpers for the WoL package.

WP_APP="/opt/wol-server"
WP_ETC="/etc/wol-server"
WP_VAR="/var/lib/wol-server"
WP_DEFAULTS="/usr/share/wol-server/defaults"
WP_SETTINGS="$WP_APP/WoL/settings"

wp_msg() {
    printf 'WoL: %s\n' "$*"
}

wp_warn() {
    printf 'WoL: WARNING: %s\n' "$*" >&2
}

wp_stop_service() {
    systemctl stop wol-server.service >/dev/null 2>&1 || true
}

wp_disable_service() {
    systemctl disable wol-server.service >/dev/null 2>&1 || true
}

wp_seed_files() {
    install -d -m 0755 "$WP_ETC" "$WP_DEFAULTS" "$WP_VAR" || return 1
    chmod 0700 "$WP_VAR" || return 1

    for file in php-auth-config.php server-config.php translation-config.php device_config.php; do
        if [ ! -e "$WP_ETC/$file" ]; then
            install -m 0600 "$WP_DEFAULTS/$file" "$WP_ETC/$file" || return 1
        fi
        chown root:root "$WP_ETC/$file" || return 1
        chmod 0600 "$WP_ETC/$file" || return 1
    done

    if [ ! -e "$WP_VAR/.htaccess" ]; then
        install -m 0644 "$WP_DEFAULTS/data.htaccess" "$WP_VAR/.htaccess" || return 1
    fi

    if [ -e "$WP_APP/data" ] && [ ! -L "$WP_APP/data" ]; then
        cp -a "$WP_APP/data/." "$WP_VAR/" || return 1
        rm -rf "$WP_APP/data" || return 1
    fi
    ln -sfn "$WP_VAR" "$WP_APP/data" || return 1

    ln -sfn "$WP_ETC/php-auth-config.php" "$WP_SETTINGS/php-auth-config.php" || return 1
    ln -sfn "$WP_ETC/server-config.php" "$WP_SETTINGS/server-config.php" || return 1
    ln -sfn "$WP_ETC/translation-config.php" "$WP_SETTINGS/translation-config.php" || return 1
    ln -sfn "$WP_ETC/device_config.php" "$WP_SETTINGS/device_config.php" || return 1

    chown -R root:root "$WP_ETC" "$WP_VAR" || return 1
    chmod 0700 "$WP_VAR" || return 1
    return 0
}

wp_start_service() {
    if [ ! -d /run/systemd/system ]; then
        wp_warn "systemd is not running. Start wol-server.service manually."
        return 0
    fi

    systemctl daemon-reload >/dev/null 2>&1 || true
    if ! systemctl enable wol-server.service >/dev/null 2>&1; then
        wp_warn "Could not enable wol-server.service."
    fi

    if systemctl restart wol-server.service; then
        wp_msg "Service enabled and started."
    else
        wp_warn "Service could not be started. Check: journalctl -u wol-server"
    fi
    return 0
}

wp_print_summary() {
    port="$(php -r '
        $SERVER_PORT = 8090;
        if (is_file($argv[1])) { include $argv[1]; }
        echo (int) $SERVER_PORT;
    ' "$WP_ETC/server-config.php" 2>/dev/null)" || port=8090
    [ -n "$port" ] || port=8090

    wp_msg "Configuration: $WP_ETC"
    wp_msg "Devices:       $WP_ETC/device_config.php"
    wp_msg "Data:          $WP_VAR"
    wp_msg "Standard login: admin / admin (change it in Settings, Users tab)."
    wp_msg "Open: http://<server-ip>:$port/"
}

wp_after_install() {
    if ! wp_seed_files; then
        wp_warn "Could not prepare configuration and data folders."
        return 0
    fi
    wp_start_service
    wp_print_summary
    return 0
}
