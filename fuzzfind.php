<?php
declare(strict_types=1);

require_once __DIR__ . '/lib.php';

$term = $_GET['term'] ?? '';
$ebooks = app_config('EBOOKS_DIR', app_root() . '/ebooks');
if (!is_string($term) || !is_valid_search_term($term)) {
    fail_request(400, 'Invalid search term');
}

$script = app_config('FUZZ_FIND_PY_PATH');
if ($script === '') {
    fail_request(404, 'Fuzzy search is not configured');
}
if (!is_file($script) || !is_readable($script)) {
    fail_request(500, 'Fuzzy search utility is unavailable');
}
if (!is_dir($ebooks)) {
    fail_request(500, 'Ebook directory is unavailable');
}

$python = app_config('FUZZ_FIND_PYTHON', 'python3');
[$stdout, $stderr, $exitCode] = run_process([$python, $script, '-s', $term, $ebooks], 30);
if ($exitCode !== 0) {
    error_log('fuzzfind.php process failed: ' . trim($stderr));
    fail_request(502, 'Fuzzy search failed');
}
echo $stdout;