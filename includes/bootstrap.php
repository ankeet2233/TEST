<?php
/**
 * Shared bootstrap: config, error handling, database connection, helpers.
 * Every page includes this file (directly or through conn.php).
 */

if (defined('KSL_BOOTSTRAPPED')) {
    return;
}
define('KSL_BOOTSTRAPPED', true);

$GLOBALS['config'] = require __DIR__ . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', $GLOBALS['config']['debug'] ? '1' : '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/media.php';
require_once __DIR__ . '/ocr.php';

send_security_headers();
