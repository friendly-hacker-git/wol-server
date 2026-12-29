<?php
/* Made with Open Code (AI) for the world */
/* ============================================================================
   WOL SCHEDULE - BACKGROUND SCHEDULER
   ============================================================================
   Started by "start-server.sh" together with the web server (or by the
   systemd service of the system package). It checks the schedule file every
   20 seconds and wakes all due devices via Wake-on-LAN.

   Manual test run (does NOT send real magic packets):

       WOL_SCHEDULER_DRY_RUN=1 php scripts/scheduler.php --once

   Options:
       --once      check once, then exit (useful for tests / cron)
       --verbose   print every tick to the terminal
   ============================================================================ */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("This script can only be started from the command line.\n");
}

require __DIR__ . '/lib.php';

set_time_limit(0);
ignore_user_abort(true);

$once    = in_array('--once', $argv, true);
$verbose = in_array('--verbose', $argv, true);

wl_ensure_data();

echo "WoL scheduler started at " . date('Y-m-d H:i:s') . " (timezone: "
   . date_default_timezone_get() . ")\n";

$running = true;

if (function_exists('pcntl_signal') && function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    $stop = function () use (&$running) { $running = false; };
    pcntl_signal(SIGTERM, $stop);
    pcntl_signal(SIGINT, $stop);
}

do {
    wl_write_heartbeat();

    try {
        $handled = wl_process_due();
        if ($verbose && count($handled) > 0) {
            foreach ($handled as $entry) {
                echo date('Y-m-d H:i:s') . ' ' . $entry['outcome'] . ' ('
                   . wl_describe($entry['item']) . ")\n";
            }
        }
    } catch (Throwable $e) {
        fwrite(STDERR, date('Y-m-d H:i:s') . ' scheduler error: ' . $e->getMessage() . "\n");
    }

    if ($once) { break; }
    sleep(20);
} while ($running);

echo "WoL scheduler stopped at " . date('Y-m-d H:i:s') . "\n";
