<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib.php';

$failures = 0;

function check(string $name, bool $condition): void
{
    global $failures;
    if ($condition) {
        echo "PASS {$name}\n";
        return;
    }
    $failures++;
    echo "FAIL {$name}\n";
}

check('accepts a valid MD5', is_valid_md5('0123456789abcdef0123456789abcdef'));
check('rejects an invalid MD5', !is_valid_md5('../bad'));
check('accepts a normal destination', safe_destination('Book Name.pdf') === 'Book Name.pdf');
check('rejects destination path separators', safe_destination('../../Book.pdf') === '');
check('rejects an empty destination', safe_destination('../') === '');
check('accepts ISBN-like lookup terms', is_valid_lookup_term('978-1-23'));
check('rejects lookup shell characters', !is_valid_lookup_term('123;rm'));
check('accepts a simple fuzzy search', is_valid_search_term('phenomenology'));
check('rejects multiline fuzzy searches', !is_valid_search_term("phenomenology\nx"));
check('parses saved status', parse_download_status('2026-01-01 01:01:01 (x) saved [10/10]') === 'Saved!');
check('parses progress status', parse_download_status(' 45%[====>] 100K') === 'Downloading 45%');
check('parses HTTP error status', parse_download_status('ERROR 404: Not Found') === 'ERROR 404');
check('parses initial saving status', parse_download_status("Saving to: 'book.pdf'") === 'Downloading 0%');

exit($failures === 0 ? 0 : 1);
