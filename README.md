# om-cryfio-admin

The administration panel of OM-Cryfio, built on Dolibarr. A custom module holds the OM-Cryfio features. Files are encrypted on users' devices: the panel never sees file contents, keys or filenames.

**Status:** the module has Owner and Admin roles, two-factor authentication and an empty home page.

## Requirements
- Git
- PHP 8.2 or later and Composer
- Docker with Docker Compose

## Development setup
PHP and Dolibarr run on your machine. PostgreSQL runs in Docker. Run all commands from the repository root. Where Windows (PowerShell) and Linux differ, the block shows both: run the one for your system. Dolibarr is installed next to the repository, in `../dolibarr`.

1. Create your settings file, then open `.env` and replace `change-me`.

   ```
   cp .env.example .env
   ```

2. Start PostgreSQL. It listens on port 5433 of your machine.

   ```
   docker compose -f compose.dev.yaml up -d
   ```

3. Enable the PHP extensions `curl`, `gd`, `intl`, `mbstring`, `pgsql` and `pdo_pgsql`.

   ```
   # Windows: in php.ini, remove the ";" in front of these lines
   extension=curl
   extension=gd
   extension=intl
   extension=mbstring
   extension=pgsql
   extension=pdo_pgsql

   # Linux (Ubuntu, Debian)
   sudo apt install php-curl php-gd php-intl php-mbstring php-pgsql
   ```

4. Download Dolibarr.

   ```
   git clone --depth 1 --branch 24.0.2 https://github.com/Dolibarr/dolibarr.git ../dolibarr
   ```

5. Install the module's libraries.

   ```
   composer install -d omcryfioadmin
   ```

6. Link the module into Dolibarr.

   ```
   # Windows
   New-Item -ItemType Junction -Path ../dolibarr/htdocs/custom/omcryfioadmin -Target "$PWD\omcryfioadmin"

   # Linux
   ln -s "$PWD/omcryfioadmin" ../dolibarr/htdocs/custom/omcryfioadmin
   ```

7. Create an empty configuration file.

   ```
   # Windows
   New-Item ../dolibarr/htdocs/conf/conf.php

   # Linux
   touch ../dolibarr/htdocs/conf/conf.php
   ```

8. Start the web server and keep it running.

   ```
   php -S localhost:8080 -t ../dolibarr/htdocs
   ```

9. Open http://localhost:8080/install/ and follow the wizard. On the configuration page:
   - On Windows, replace every `\` with `/` in both directory fields. With backslashes the installation can fail.
   - Make sure the documents directory ends in `dolibarr/documents`, not `dolibarr/htdocs`.
   - Choose PostgreSQL as the database type, server `127.0.0.1`, port `5433`.
   - Enter the database name, user and password from your `.env`. Leave both creation boxes unticked: Docker has already created them.

10. Lock the installer, from a second terminal.

    ```
    # Windows
    New-Item ../dolibarr/documents/install.lock

    # Linux
    touch ../dolibarr/documents/install.lock
    ```

11. Sign in at http://localhost:8080, go to **Home > Setup > Modules/Applications** and enable **OM-Cryfio Administration**. Its home page is under the **OM-Cryfio** menu.

    Roles are granted on a user's **Permissions** tab: **Admin** or **Owner**. A Dolibarr administrator has full control of the installation, so only Owners should be one.

12. From then on every account needs two-factor authentication. On the next page you are asked to scan a QR code with an authenticator app, enter its code and save your recovery codes.

    Each user's page (your name at the top right) has a **Two-factor** tab. On your own tab you can generate new recovery codes or link a new phone. Owners and Dolibarr administrators can open another user's tab and reset it, but only after that user has asked for it with **Ask for a reset** on the code page at sign-in. Signing in with a code cancels the request. Only a Dolibarr administrator can reset a Dolibarr administrator.

## Layout
| Path | Content |
|---|---|
| `omcryfioadmin/` | The Dolibarr module: pages, classes, SQL tables and Twig templates |
| `compose.dev.yaml` | PostgreSQL for development |
| `docs/roadmap.md` | Planned features |

## Daily use
- Start the database with `docker compose -f compose.dev.yaml up -d`, then the web server with the command in step 8.
- Code changes in `omcryfioadmin/` apply on the next page load.
- After changing the module's permissions, menu or tabs, disable and enable the module again.
- If you lose both your authenticator and your recovery codes, click **Ask for a reset** on the code page, then have an Owner or administrator reset you from your Two-factor tab. If none of them can sign in, this removes two-factor setup for every account in development: `docker compose -f compose.dev.yaml exec postgres psql -U <DOLI_DB_USER> -d <DOLI_DB_NAME> -c "TRUNCATE llx_omcryfioadmin_totp, llx_omcryfioadmin_recovery_code"`.
- `docker compose -f compose.dev.yaml down` stops the database and keeps the data; add `-v` to erase it.
