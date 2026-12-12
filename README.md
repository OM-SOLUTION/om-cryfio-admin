# om-cryfio-admin

The administration panel of OM-Cryfio, built on Dolibarr. A custom module holds the OM-Cryfio features. Files are encrypted on users' devices: the panel never sees file contents, keys or filenames.

**Status:** base setup. The module can be enabled and shows an empty home page.

## Requirements
- Git
- Docker with Docker Compose
- PHP 8.2 or later and Composer, to install the module's libraries

## Setup
Run all commands from the repository root.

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

## Layout
| Path | Content |
|---|---|
| `cryfioadmin/` | The Dolibarr module: pages and Twig templates |
| `compose.yaml` | Dolibarr and PostgreSQL for your machine |

## Daily use
- Code changes in `cryfioadmin/` apply on the next page load.
- After changing the module's permissions or menu, disable and enable the module again.
- `docker compose down` stops everything and keeps the data; add `-v` to erase it.
