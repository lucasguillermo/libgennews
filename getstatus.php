<?php
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

$md5 = $_GET['md5'] ?? '';
if (!is_string($md5) || !is_valid_md5($md5)) {
    fail_request(400, 'Invalid MD5');
}

$logDir = log_directory();
$logFile = rtrim($logDir, '/') . '/' . $md5 . '.log';
if (!is_file($logFile) || !is_readable($logFile)) {
    echo 'Log findes ikke';
    exit;
}

$log = file_get_contents($logFile);
echo $log === false ? 'Status unavailable' : parse_download_status($log);