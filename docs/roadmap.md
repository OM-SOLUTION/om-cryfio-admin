# Roadmap

The administration panel is separate from the storage platform. It keeps its own administrative data in Dolibarr; account data and quotas come from the backend.

## Features

| # | Feature | What it does | Needs backend | Status |
|---|---|---|---|---|
| 1 | Base setup | module, home page, setup with and without Docker | No | Done |
| 2 | Permissions | separate "view" and "manage" rights for individual admin accounts | No | To do |
| 3 | Two-factor authentication | authenticator app code at sign-in, recovery codes | No | To do |
| 4 | Action log | who did what, when and why | No | To do |
| 5 | Backend connection | secure link to the backend (mutual TLS), checks the data received | Yes | To do |
| 6 | Accounts page | list accounts with status, registration date, usage and quota; suspend, reactivate, change quota | Yes | To do |
| 7 | Reports | number of accounts, total storage, growth | Yes | To do |
| 8 | Cleanup and branding | disable unused Dolibarr modules, OM-Cryfio name and logo | No | Later |
| 9 | Container image | ready-to-deploy Dolibarr with the module | No | Later |

## Approach
- One branch and one pull request per feature.
- Each feature is tested before it is merged.
- Administrators never see file contents, keys, filenames, folder structures or sharing relationships.
