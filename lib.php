<?php

declare(strict_types=1);

function load_dot_env(string $path): void
{
    if (!is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if ($name !== '' && getenv($name) === false) {
            putenv($name . '=' . $value);
        }
    }
}

function app_config(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

function app_root(): string
{
    return dirname(__FILE__);
}

load_dot_env(app_root() . '/.env');

function libgen_base_url(): string
{
    $url = rtrim(app_config('LIBGEN_BASE_URL', 'https://libgen.org'), '/');
    $parts = parse_url($url);
    if ($parts === false || !isset($parts['scheme'], $parts['host']) ||
        !in_array($parts['scheme'], ['https', 'http'], true)) {
        throw new RuntimeException('Invalid LIBGEN_BASE_URL');
    }
    return $url;
}

function download_directory(): string
{
    $directory = app_config('DOWNLOAD_DIR', app_root() . '/downloads');
    return str_starts_with($directory, '/') ? rtrim($directory, '/') : rtrim(app_root() . '/' . $directory, '/');
}

function log_directory(): string
{
    $directory = app_config('LOG_DIR', app_root() . '/logs');
    return str_starts_with($directory, '/') ? rtrim($directory, '/') : rtrim(app_root() . '/' . $directory, '/');
}

function ensure_directory(string $directory): bool
{
    if (is_dir($directory)) {
        return is_writable($directory);
    }
    return mkdir($directory, 0775, true) && is_writable($directory);
}

function fail_request(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

function is_valid_md5(string $md5): bool
{
    return preg_match('/\A[0-9a-fA-F]{32}\z/', $md5) === 1;
}

function safe_destination(string $dest): string
{
    if (str_contains($dest, '/') || str_contains($dest, '\\')) {
        return '';
    }
    $dest = str_replace("\0", '', $dest);
    $dest = preg_replace('/[\x00-\x1F\x7F]/', '', $dest);
    $dest = trim((string) $dest);
    if ($dest === '' || $dest === '.' || $dest === '..' || strlen($dest) > 255) {
        return '';
    }
    return $dest;
}

function is_valid_lookup_term(string $term): bool
{
    return preg_match('/\A[-0-9a-zA-Z.]+\z/', $term) === 1;
}

function is_valid_search_term(string $term): bool
{
    return $term !== '' && strlen($term) <= 500 &&
        preg_match('/[\r\n"\x00]/', $term) !== 1;
}

function run_process(array $command, int $timeoutSeconds = 30): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes);
    if (!is_resource($process)) {
        return ['', '', 1];
    }
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $stdout = '';
    $stderr = '';
    $deadline = microtime(true) + $timeoutSeconds;
    do {
        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        usleep(10000);
    } while (microtime(true) < $deadline);

    if (isset($status) && $status['running']) {
        proc_terminate($process);
        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    return [$stdout, $stderr, $exitCode];
}

function parse_download_status(string $log): string
{
    if (preg_match('/ saved \[\d+\/\d+\]/', $log)) {
        return 'Saved!';
    }
    if (preg_match('/ERROR \d+/', $log, $match)) {
        return $match[0];
    }
    if (preg_match('/(\d+%)[^%]+$/', $log, $match)) {
        return 'Downloading ' . $match[1];
    }
    if (strpos($log, 'Saving to/') !== false || strpos($log, 'Saving to ') !== false ||
        strpos($log, 'Saving to:') !== false) {
        return 'Downloading 0%';
    }
    return '';
}
