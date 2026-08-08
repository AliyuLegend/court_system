<?php
define('APP_NAME', 'MCL Court Filing System');
define('COURT_NAME', 'Magistrate Court Lafia');
define('BASE_URL', 'http://localhost/court_system/');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/documents/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_TYPES', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
define('SESSION_LIFETIME', 7200);
define('CASE_PREFIX', 'MCL');
date_default_timezone_set('Africa/Lagos');
error_reporting(E_ALL);
ini_set('display_errors', 0);
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>SESSION_LIFETIME,'path'=>'/','httponly'=>true,'samesite'=>'Strict']);
    session_start();
}
