<?php
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

$md5 = $_GET['md5'] ?? '';
$dest = is_string($_GET['dest'] ?? null) ? safe_destination($_GET['dest']) : '';
if (!is_string($md5) || !is_valid_md5($md5)) {
    fail_request(400, 'Invalid MD5');
}
if ($dest === '') {
    fail_request(400, 'Invalid destination');
}

$downloadDir = download_directory();
$logDir = log_directory();
if (!ensure_directory($downloadDir) || !ensure_directory($logDir)) {
    fail_request(500, 'Download directories are not writable');
}

$wget = app_config('WGET_PATH', '/usr/bin/wget');
if (!is_executable($wget)) {
    fail_request(500, 'wget is unavailable');
}

$destFile = rtrim($downloadDir, '/') . '/' . $dest;
$logFile = rtrim($logDir, '/') . '/' . $md5 . '.log';
$url = libgen_base_url() . '/get.php?' . http_build_query(['md5' => $md5]);
$command = [
    $wget,
    '--continue',
    '--wait=60',
    '--random-wait',
    '--retry-connrefused',
    '--background',
    '-o',
    $logFile,
    '-O',
    $destFile,
    $url,
];
[,$stderr, $exitCode] = run_process($command, 5);
if ($exitCode !== 0) {
    error_log('down.php wget failed: ' . trim($stderr));
    fail_request(502, 'Download could not be started');
}