# GreenPower CCSM

GreenPower CCSM is an independently installable club-management application.
The dbold.es portfolio and CCSM use separate application code, configuration,
and databases.

## Local development

1. Copy `config/config.example.php` to `config/config.php`.
2. Set the local database connection and URL in `config/config.php`.
3. Create an empty database for CCSM and import/install its schema.
4. Keep uploads, sessions, logs, and `config/config.php` out of Git.

## Hosting

For `ccsm.dbold.es`, configure the subdomain's document root to the CCSM
application directory. Upload this repository's contents there and run
`https://ccsm.dbold.es/install.php`. Configure a dedicated database and
database user for CCSM; do not reuse dbold.es credentials or database.

See [DESPLIEGUE_PRODUCCION.md](./DESPLIEGUE_PRODUCCION.md) for the full
installation and update procedure.

## VS Code SFTP

The optional `Natizyskunk.sftp` extension can upload this project over SFTP.
Copy `.vscode/sftp.json.example` to `.vscode/sftp.json` and fill in the server,
username, and remote application path from FileZilla. The example keeps
upload-on-save disabled and excludes local configuration and runtime data.
The extension prompts for the password if none is stored in its config.

## Standalone distribution

The official website remains unchanged. To build a clean application edition
with a minimal login, disabled demo/contact routes, a guided installer, and
Spanish installation, usage, and maintenance manuals:

```bash
python3 bin/empaquetar.py --output /path/outside-the-repository/GreenPower-CCSM.zip
```

Python 3.9+ is required only on the build machine. The builder uses an explicit
runtime allowlist, generates neutral placeholder images, and never copies local
configuration, uploads, sessions, demo data, development tools, or FTP settings.
It writes a per-file manifest, build metadata, and an external SHA-256 checksum.
Use `--epoch SECONDS` (or `SOURCE_DATE_EPOCH`) for reproducible build timestamps.
Source changes are included; `VERSION.json` identifies their payload hash and
whether the source tree had uncommitted changes.

Only the archive receives `config/distribution.php`. Keep this marker on the
installed application. Do not deploy the standalone ZIP over the official site.
See [distribution/LEEME.md](distribution/LEEME.md) for the included documentation.
The installer is progressive-enhancement HTML: with JavaScript it guides the
user through environment, connection, account, and review; without JavaScript
all sections remain usable in a single form. No external resources are loaded.

Distribution checks (the HTTP checks use isolated temporary MariaDB databases
with the local development connection, never its business tables):

```bash
python3 tests/distribucion_paquete.py
python3 tests/distribucion_http.py --archive /path/to/GreenPower-CCSM.zip
python3 tests/distribucion_http.py --preview
```

The last command prints a temporary installer URL and stays running until
interrupted. With Playwright available on the test machine, run
`node tests/instalador_browser.js http://127.0.0.1:PORT` against that URL.
The same exported `testInstaller(page, base)` callback can run in a managed
Playwright session. It checks validation, safe review, mobile layout, connection
failure, and fallback with the enhancement script blocked. The PHP CLI server
used by these tests does not validate Apache `.htaccess` behavior; verify that
separately on the target hosting before using real data.
