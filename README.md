# OM-Cryfio Admin

**The administration panel of OM-Cryfio, an end-to-end encrypted file storage service.**

Files are encrypted on the user's device before they are uploaded. This panel is built on Dolibarr, with a custom module that holds the OM-Cryfio features. It is meant for managing accounts, and it never receives a password, a private key or the contents of a file.

[Features](#features) · [Security model](#security-model) · [Architecture](#architecture) · [Quick start](#quick-start) · [Configuration](#configuration) · [Testing](#testing) · [Deployment](#deployment) · [Contributing](#contributing)

**Related repositories:** [om-cryfio-backend](https://github.com/OM-SOLUTION/om-cryfio-backend) (REST API) and [om-cryfio-mobile](https://github.com/OM-SOLUTION/om-cryfio-mobile) (Android app).

Current module version: 0.1.0. The panel runs on Dolibarr 24 and is developed for ENSAH (2026-2027).

## Features

This is the base setup:

- **OM-Cryfio module**, enabled from Dolibarr's module list
- **Home page** under its own OM-Cryfio menu
- **Owner and Admin roles** that control who can open it. An Owner can do everything an Admin can.
- **Twig templates** for the module's pages

Two-factor authentication, the connection to the backend and account management are not available yet. See the [roadmap](docs/roadmap.md).

## Security model

The panel is for administration only. It is designed around what an administrator must never see.

| Data | What the panel has |
|---|---|
| Passwords of OM-Cryfio users | Never received. |
| Private keys and file keys | Never received. |
| File contents | Never received. |
| File and folder names, sharing relationships | Not shown to administrators. |
| Administrator accounts | Stored by Dolibarr in its own database. |

Today the panel does not connect to the backend, so it holds no data about OM-Cryfio users at all.

## Architecture

```mermaid
flowchart LR
    Admin["Administrator<br/>web browser"]
    Panel["Dolibarr<br/>OM-Cryfio module"]
    PG[("PostgreSQL<br/>administration data")]
    API["Backend API<br/>accounts and storage"]

    Admin --> Panel
    Panel --> PG
    Panel -.->|planned| API
```

The panel has its own database, separate from the backend's. A page of the module works like this:

```mermaid
sequenceDiagram
    participant Admin as Administrator
    participant Page as Module page
    participant Dolibarr
    participant Twig

    Admin->>Page: Open the page
    Page->>Dolibarr: Load the session and check the permission
    Dolibarr-->>Page: Allowed
    Page->>Twig: Render the template
    Twig-->>Admin: Page inside Dolibarr's header and menu
```

### Tech stack

| Area | Technology |
|---|---|
| Platform | Dolibarr 24.0.2 |
| Language | PHP 8.2 or later |
| Templates | Twig 3 |
| Data | PostgreSQL 17 |
| Dependencies | Composer |

## Quick start

You need **Git**, **PHP 8.2 or later**, **Composer** and **Docker** with Compose.

PHP and Dolibarr run on your machine. PostgreSQL runs in Docker. Dolibarr is installed next to the repository, in `../dolibarr`. Run all commands from the repository root.

**1. Clone the repository and create your `.env` file**

```bash
git clone https://github.com/OM-SOLUTION/om-cryfio-admin.git
cd om-cryfio-admin
cp .env.example .env
```

Open `.env` and replace `change-me`.

**2. Start PostgreSQL**

```bash
docker compose -f compose.dev.yaml up -d
```

It listens on port 5433 of your machine.

**3. Enable the PHP extensions** `curl`, `gd`, `intl`, `mbstring`, `pgsql` and `pdo_pgsql`

Linux (Ubuntu, Debian):

```bash
sudo apt install php-curl php-gd php-intl php-mbstring php-pgsql
```

Windows: in `php.ini`, remove the `;` in front of these lines:

```ini
extension=curl
extension=gd
extension=intl
extension=mbstring
extension=pgsql
extension=pdo_pgsql
```

**4. Download Dolibarr and install the module's libraries**

```bash
git clone --depth 1 --branch 24.0.2 https://github.com/Dolibarr/dolibarr.git ../dolibarr
composer install -d omcryfioadmin
```

**5. Link the module into Dolibarr and create an empty configuration file**

Linux:

```bash
ln -s "$PWD/omcryfioadmin" ../dolibarr/htdocs/custom/omcryfioadmin
touch ../dolibarr/htdocs/conf/conf.php
```

Windows PowerShell:

```powershell
New-Item -ItemType Junction -Path ../dolibarr/htdocs/custom/omcryfioadmin -Target "$PWD\omcryfioadmin"
New-Item ../dolibarr/htdocs/conf/conf.php
```

**6. Start the web server and keep it running**

```bash
php -S localhost:8080 -t ../dolibarr/htdocs
```

**7. Install Dolibarr**

Open <http://localhost:8080/install/> and follow the wizard. On the configuration page:

- On Windows, replace every `\` with `/` in both directory fields. With backslashes the installation can fail.
- Make sure the documents directory ends in `dolibarr/documents`, not `dolibarr/htdocs`.
- Choose PostgreSQL as the database type, server `127.0.0.1`, port `5433`.
- Enter the database name, user and password from your `.env`. Leave both creation boxes unticked: Docker has already created them.

Then lock the installer, from a second terminal.

Linux:

```bash
touch ../dolibarr/documents/install.lock
```

Windows PowerShell:

```powershell
New-Item ../dolibarr/documents/install.lock
```

**8. Enable the module**

Sign in at <http://localhost:8080>, go to **Home > Setup > Modules/Applications** and enable **OM-Cryfio Administration**. Its home page is under the **OM-Cryfio** menu.

Roles are granted on a user's **Permissions** tab: **Admin** or **Owner**. A Dolibarr administrator has full control of the installation, so only Owners should be one. Only Owners should have Dolibarr's permission to create or modify users too: anyone who has it can give themselves Owner.

### Daily use

- Start the database with the command in step 2, then the web server with the command in step 6.
- Code changes in `omcryfioadmin/` apply on the next page load.
- After changing the module's permissions or menu, disable and enable the module again.
- `docker compose -f compose.dev.yaml down` stops the database and keeps the data. Add `-v` to erase it.

## Configuration

Docker Compose reads these from `.env`. Enter the same values in the install wizard.

| Variable | Required | Purpose |
|---|---|---|
| `DOLI_DB_NAME` | Yes | Name of Dolibarr's database |
| `DOLI_DB_USER` | Yes | Database user |
| `DOLI_DB_PASSWORD` | Yes | Database password |

Dolibarr keeps its own settings in `../dolibarr/htdocs/conf/conf.php`, which the wizard fills in.

## Testing

There are no automated tests yet. Check the syntax of every PHP file of the module before opening a pull request.

Linux:

```bash
git ls-files -z '*.php' | xargs -0 -n 1 php -l
```

Windows PowerShell:

```powershell
git ls-files '*.php' | ForEach-Object { php -l $_ }
```

Then try your change in the browser. To check permissions, sign in as a user who has them and as a user who does not.

## Project structure

```text
omcryfioadmin/        The Dolibarr module
├── core/modules/     Module descriptor: version, permissions and menu
├── langs/            Translations
├── lib/              Shared functions, such as template rendering
├── templates/        Twig templates
└── index.php         Home page
docs/roadmap.md       Planned features
compose.dev.yaml      PostgreSQL for development
```

## Deployment

The panel is not ready to be deployed: there is no container image yet. It is planned on the [roadmap](docs/roadmap.md).

## Contributing

1. Create a feature branch from `main`.
2. Check the PHP syntax and try the change in the browser.
3. Open a pull request into `main` and request a review.

Keep in mind:

- **A page holds the logic and a template holds the markup.** Twig escapes values by default; do not turn that off for data that comes from a user.
- **Follow Dolibarr's own look** and use its functions before writing new ones.
- **Administrators never see** file contents, keys, filenames, folder structures or sharing relationships.
- **Secrets** stay in `.env` files, which Git ignores.
