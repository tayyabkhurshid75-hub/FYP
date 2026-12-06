<?php
declare(strict_types=1);
const APP_NAME = 'PGLMS';
const APP_VERSION = '1.0.0';

if (PHP_SAPI !== 'cli' && !empty($_SERVER['SCRIPT_NAME'])) {
    $detectedBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    define('BASE_PATH', $detectedBase === '.' ? '' : $detectedBase);
} else {
    define('BASE_PATH', '/postgraduate-system');
}
const DB_HOST = '127.0.0.1';
const DB_NAME = 'pglms_full';
const DB_USER = 'root';
const DB_PASS = '';
const UPLOAD_DIR = __DIR__ . '/../uploads';
const MAX_UPLOAD_BYTES = 10 * 1024 * 1024;

date_default_timezone_set('Asia/Karachi');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('PGLMS_SESSION');
    session_set_cookie_params(['httponly'=>true,'secure'=>false,'samesite'=>'Lax']);
    session_start();
}
