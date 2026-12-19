# om-cryfio-admin

The administration panel of OM-Cryfio, built on Dolibarr. A custom module holds the OM-Cryfio features. Files are encrypted on users' devices: the panel never sees file contents, keys or filenames.

**Status:** base setup. The module can be enabled and shows an empty home page.

## Requirements
- Git
- PHP 8.2 or later and Composer
- Docker with Docker Compose, or a local PostgreSQL server

## Setup
Choose one of the two setups. Run all commands from the repository root.

### With Docker

1. Create your settings file, then open `.env` and replace `change-me`. Use letters and digits only: a quote in the password breaks Dolibarr's configuration file.

   ```
   cp .env.example .env
   ```

2. Install the module's libraries.

   ```
   composer install -d cryfioadmin
   ```

3. Start Dolibarr and PostgreSQL.

   ```
   docker compose up -d
   ```

4. Open http://localhost:8080/install/ and follow the wizard. It creates the database tables and your administrator account. The official image does not do this by itself on PostgreSQL.

5. Lock the installer.

   ```
   docker compose exec dolibarr touch /var/www/documents/install.lock
   ```

6. Sign in at http://localhost:8080, go to **Home > Setup > Modules/Applications** and enable **OM-Cryfio Administration**. Its home page is under the **OM-Cryfio** menu.

### Without Docker
The commands are for Windows PowerShell. Dolibarr is installed next to the repository, in `../dolibarr`.

1. In your `php.ini`, enable the extensions `curl`, `gd`, `intl`, `mbstring`, `pgsql` and `pdo_pgsql`.

2. Download Dolibarr.

   ```
   git clone --depth 1 --branch 24.0.2 https://github.com/Dolibarr/dolibarr.git ../dolibarr
   ```

3. Install the module's libraries.

   ```
   composer install -d cryfioadmin
   ```

4. Link the module into Dolibarr. Your changes then apply without copying.

   ```
   New-Item -ItemType Junction -Path ../dolibarr/htdocs/custom/cryfioadmin -Target "$PWD\cryfioadmin"
   ```

5. Create an empty configuration file.

   ```
   New-Item ../dolibarr/htdocs/conf/conf.php
   ```

6. Start the web server and keep it running.

   ```
   php -S localhost:8080 -t ../dolibarr/htdocs
   ```

7. Open http://localhost:8080/install/ and follow the wizard. On the configuration page:
   - In both directory fields, replace every `\` with `/`. With backslashes the installation can fail.
   - Make sure the documents directory ends in `dolibarr/documents`, not `dolibarr/htdocs`.
   - Choose PostgreSQL as the database type.
   - To have the wizard create the database, tick both creation boxes and enter your PostgreSQL superuser.

8. Lock the installer, from a second terminal.

   ```
   New-Item ../dolibarr/documents/install.lock
   ```

9. Sign in at http://localhost:8080, go to **Home > Setup > Modules/Applications** and enable **OM-Cryfio Administration**.

## Layout
| Path | Content |
|---|---|
| `cryfioadmin/` | The Dolibarr module: pages and Twig templates |
| `compose.yaml` | Dolibarr and PostgreSQL for your machine |

## Daily use
- Code changes in `cryfioadmin/` apply on the next page load.
- After changing the module's permissions or menu, disable and enable the module again.
- With Docker, `docker compose down` stops everything and keeps the data; add `-v` to erase it.
