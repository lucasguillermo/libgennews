<?php
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

$isbn = $_GET['isbn'] ?? '';
if (!is_string($isbn) || !is_valid_lookup_term($isbn)) {
    fail_request(400, 'Invalid ISBN');
}

$script = app_config('ISBN_PY_PATH');
if ($script === '') {
    fail_request(404, 'ISBN lookup is not configured');
}
if (!is_file($script) || !is_readable($script)) {
    fail_request(500, 'ISBN lookup utility is unavailable');
}

$python = app_config('ISBN_PYTHON', 'python3');
[$stdout, $stderr, $exitCode] = run_process([$python, $script, $isbn], 15);
if ($exitCode !== 0) {
    error_log('lookup.php process failed: ' . trim($stderr));
    fail_request(502, 'ISBN lookup failed');
}

echo trim((string) explode("\n", $stdout, 2)[0]);