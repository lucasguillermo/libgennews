# libgennews

A small PHP page for listing, filtering, and downloading recent LibGen books.

## Requirements

- PHP 8.1 or newer
- `wget`
- Optional Python utilities for ISBN lookup and fuzzy ebook search

## Running locally

1. Copy `.env.example` to `.env` and adjust the values.
2. Start the PHP server:

   ```sh
   php -S 127.0.0.1:8000
   ```

3. Open `http://127.0.0.1:8000/`.

Environment variables:

- `LIBGEN_BASE_URL`: LibGen base URL.
- `DOWNLOAD_DIR`: directory for downloaded books.
- `LOG_DIR`: directory for `wget` status logs.
- `ISBN_PYTHON` and `ISBN_PY_PATH`: Python executable and optional ISBN utility script.
- `FUZZ_FIND_PYTHON`, `FUZZ_FIND_PY_PATH`, and `EBOOKS_DIR`: optional fuzzy-search configuration.

The page loads optional `.env` files at startup. Shell command arguments are passed directly to PHP process APIs; no request text is interpolated into a shell command.

## Tests

Run the focused PHP test script:

```sh
php tests/run.php
```
