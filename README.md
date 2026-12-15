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

## Interface languages

The source supports Spanish, English, Catalan, German and Dutch using local
translations; no translation service is required. The standalone download starts
in Spanish and includes only the Spanish catalog. The package builder also
creates separate English, Catalan, German and Dutch language-pack ZIPs. Each
account stores its language preference. Existing installations must apply
`migracion_idioma_usuario.sql` before deploying the language selector.

Sign-in, navigation, member and product screens, the dispensary, category and
variety management, tickets and invoices have local translations. Other sections
and some server-side messages remain in Spanish. Names and other data entered by
the club are not translated.

The optional invoice plugin uses FPDF's built-in Windows-1252 font and requires the PHP mbstring
extension. They report an error rather than corrupting unsupported characters
(such as emoji or non-Latin scripts). The PDFs are not tagged for accessibility.

## VS Code SFTP

The optional `Natizyskunk.sftp` extension can upload this project over SFTP.
Copy `.vscode/sftp.json.example` to `.vscode/sftp.json` and fill in the server,
username, and remote application path from FileZilla. The example keeps
upload-on-save disabled and excludes local configuration and runtime data.
The extension prompts for the password if none is stored in its config.

## Standalone distribution

To build a clean application edition with a minimal login, disabled
demo/contact routes, a guided installer, and Spanish installation, usage, and
maintenance manuals:

```bash
python3 bin/empaquetar.py --output /path/outside-the-repository/GreenPower-CCSM.zip
```

Python 3.9+ is required only on the build machine. The builder uses an explicit
runtime allowlist, generates neutral placeholder images, and never copies local
configuration, uploads, sessions, demo data, development tools, or FTP settings.
Alongside the Spanish-only application ZIP, it creates one optional language-pack
ZIP per supported additional language and separate tickets, invoices and reports
plugin ZIPs. The standalone application does not include those functions unless their
plugins are installed. Existing installations retaining the legacy controllers
keep those functions. See the bundled maintenance guide before adding or
removing a plugin. It writes per-file manifests, build
metadata for the application package, and external SHA-256 checksums.
Use `--epoch SECONDS` (or `SOURCE_DATE_EPOCH`) for reproducible build timestamps.
Source changes are included; `VERSION.json` identifies their payload hash and
whether the source tree had uncommitted changes.

The source also contains an experimental detached Ed25519 signing tool,
`bin/firma-paquetes.php`, which requires the PHP sodium extension. It can
generate a key pair, sign an archive, and verify a signature; run it without
arguments for usage. Keep the private key in a directory accessible only to its
owner (mode 0700), outside both
the repository and the web document root, and maintain a secure backup.
Signing is not yet integrated with the package builder or installation process:
the application does not currently verify these signatures, and no trusted
public key or signed-update mechanism has been configured.

On the official site, the public landing page is `/inicio`; sign-in (`/login`),
demo (`/demo`) and language downloads (`/descargar`) are separate. The downloads
page links to the four language ZIPs and their checksums in
`public/descargas/idiomas/`. Publishing the language
packs does not require replacing the application ZIP. When the application
root is the document root, its `.htaccess` maps `/descargas/` to that directory;
preserve any hosting-specific rules when updating it. For the upload and
verification procedure, see [DESPLIEGUE_PRODUCCION.md](DESPLIEGUE_PRODUCCION.md#publicar-los-paquetes-de-idioma-de-la-web-oficial).

The public landing page uses its own stylesheet and demo screenshots in
`public/css/sitio/`. The screenshots show only fictional demo data and the
Spanish interface. Include that directory when deploying the official website;
it is not part of the standalone package.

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
