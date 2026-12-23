# Roadmap

The administration panel is separate from the storage platform. It keeps its own administrative data in Dolibarr; account data comes from the backend, which also keeps the audit log of administrative actions.

## Features

| # | Feature | What it does | Needs backend | Status |
|---|---|---|---|---|
| 1 | Base setup | module, home page, local development setup | No | Done |
| 2 | Roles and permissions | Owner and Admin roles on individual accounts | No | Done |
| 3 | Two-factor authentication | authenticator app code at sign-in, recovery codes, reset on the user's request by an Owner or Dolibarr administrator | No | To do |
| 4 | Backend connection | one secret key per role over a private network, checks the data received | Yes | To do |
| 5 | Accounts | search and view accounts, status and storage used; suspend, reactivate, sign a user out | Yes | To do |
| 6 | Owner screens | statistics, audit log, maintenance mode, registration settings | Yes | To do |
| 7 | Sign-in log | sign-ins to Dolibarr and two-factor resets, for Owners | No | To do |
| 8 | Cleanup and branding | disable unused Dolibarr modules, hide the user form fields an account does not need (address, phone and fax, salary and rates, job position, date of birth), OM-Cryfio name and logo | No | Later |
| 9 | Container image | ready-to-deploy Dolibarr with the module | No | Later |

## Approach
- One branch and one pull request per feature.
- Each feature is tested before it is merged.
- Administrators never see file contents, keys, filenames, folder structures or sharing relationships.
