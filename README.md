# Grapes CMS

The GrapesJS CMS ([`carepeerinfotech/cms`](https://github.com/carepeerinfotech/cms)) on its own, in a plain Laravel 13 app (PHP 8.3+). No ecommerce: the CMS serves the site and runs the panel at `/cms` with the page editor, layouts, reusable components, media, menus, forms, categories, backups and settings.

## Setup

The CMS is a private repository, included as a git submodule in `packages/cms`. You need SSH access to it. The app runs whatever commit the submodule has checked out: Composer doesn't install it, it only autoloads its namespaces from `packages/`.

`.gitmodules` points the submodule at the SSH alias `gh-cms`, which a server sets up for its deploy key (see [Server setup](#server-setup)). On your own machine, map it back to github.com once:

```bash
git config --global url."git@github.com:".insteadOf "git@gh-cms:"
```

```bash
git clone --recurse-submodules <this repo> grapes-cms && cd grapes-cms
# already cloned without it: git submodule update --init

composer install
cp .env.example .env && php artisan key:generate
```

The submodule follows the CMS's `ecommerce-integration` branch, the same one [grapes-ecom](https://github.com/carepeerinfotech/grapesjs-ecom-template) uses, so both apps run the same CMS. To work on the CMS, `cd packages/cms`, commit and push there, then commit the updated `packages/cms` pointer in this repo.

Because Composer doesn't install the CMS, this app does what package discovery would:
- `bootstrap/providers.php` registers `CMSServiceProvider`, and `config/app.php` adds the `CMS` facade alias.
- `composer.json` requires the CMS's own dependencies. When it adds one to its `composer.json`, add it here too (`SubmodulePackagesTest` fails until you do).

The submodule is at the CMS release `v2.4.0`. The panel, the editors and the CMS toolbar show it (`CMS v2.4.0`): the CMS sets its release in its own code, so it shows without Composer.

Edit `.env`:

- **Database:** use **MySQL** (`DB_CONNECTION=mysql`, plus host, name and credentials). CMS backups use `mysqldump`, and importing a site backs up first, so import won't work on SQLite.
- **First admin:** set `ADMIN_EMAIL` and `ADMIN_PASSWORD`. The seeder creates an admin from them (or makes the user with that email one) and does nothing if either is empty.
- **Media:** uploads go to `public/media` (ignored by git).

Then create the schema, the first admin and a home page:

```bash
php artisan migrate --seed
```

`composer dev` runs the dev server.

| Where | URL |
| --- | --- |
| Site | `/` (served by the CMS) |
| Admin login | `/admin` or `/admin/login` (as in grapes-ecom) |
| CMS panel | `/cms` |
| CMS API | `/api/cms` (docs in `public/docs`) |

## Server setup

A server clones the app and its private submodule with one GitHub deploy key per repo. [`server-init.sh`](https://gist.github.com/carepeerinfotech/870b1d04bd737a0f841609d6329d8dea) generates the keys and writes an SSH alias for each repo (`gh-<repo>`) into `~/.ssh/config`:

```bash
curl -fsSL https://gist.githubusercontent.com/carepeerinfotech/870b1d04bd737a0f841609d6329d8dea/raw/gistfile1.txt -o server-init.sh
chmod +x server-init.sh

REPO=git@github.com:carepeerinfotech/grapesjs-info-template.git SUBMODULES='git@gh-cms:carepeerinfotech/cms.git' ./server-init.sh
```

It prints each public key with the page to add it on. Add them as deploy keys (read-only), press enter, and it checks that every alias reaches its repo. Then clone with the alias it prints:

```bash
git clone --recurse-submodules gh-grapesjs-info-template:carepeerinfotech/grapesjs-info-template.git grapes-cms
```

Set up `.env` as above, then run `./deploy.sh` for each deploy.

## Admin login

The login is the app's, not the CMS's: the CMS has no users of its own and trusts the app's session.

- **Admins** are users with `is_admin` set. Only they can sign in at `/admin/login`; anyone else gets the same "credentials don't match" answer as a wrong password. Sign-in is limited to 10 attempts a minute.
- **The panel** (`config/cms.php`) runs behind `auth`, so guests are sent to the login and come back to the page they asked for. The `accessCms` gate in `AppServiceProvider` lets only admins in, on every environment.
- **Log out** is in the panel's header and the CMS toolbar on public pages (`cms.auth.logout_route` is `admin.logout`).
- **More admins:** `php artisan db:seed --class=AdminUserSeeder` with other `ADMIN_EMAIL`/`ADMIN_PASSWORD` values, or set `is_admin` on an existing user.

The login page follows the CMS's `branding` config (name, logo, accent, light or dark).
