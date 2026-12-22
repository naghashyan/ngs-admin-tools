# NGS Admin Tools

NGS Admin Tools is the legacy CMS library for NGS PHP Framework 4. It provides
admin loads and actions, CRUD managers and database mappers, Smarty form
plugins, saved filters, XLSX export jobs, and notification integrations.

## Requirements

- PHP 8.4, 8.5, or 8.6 and a current Composer 2 release.
- NGS PHP Framework 4.6 or later within the 4.x line. It uses Smarty 5 and
  scssphp 2. The IMUSIC Framework 5 fork has different request and mapper APIs.
- Enable the extensions reported by `composer check-platform-reqs`. For a
  normal MySQL deployment, enable `pdo_mysql` in both the web and CLI runtimes.

## Use in an NGS application

Install a tagged Admin Tools release that declares Framework 4.6 support. For
local development, use a Composer path repository in the consuming application
pointing to this checkout. Keep the application's lock file under version
control and update Admin Tools and the framework together.

Register the admin module in the host application's `conf/modules.json` and
use its normal NGS bootstrap from `htdocs`. The host owns its route definitions,
database schema, production configuration and assets. Enable the legacy CMS
session manager and templater in the module's `conf/constants.php`:

```php
NGS()->define('SESSION_MANAGER', \ngs\AdminTools\managers\SessionManager::class);
NGS()->define('TEMPLATE_ENGINE', \ngs\AdminTools\templater\NgsCmsTemplater::class);
```

Follow a request from the host route to a load or action in `src/loads` or
`src/actions`, then to its manager, mapper and DTO. Views live in
`src/templates` and the Smarty plugin classes in `src/templater`. Browser
sources and builder manifests live in `src/web`. Rebuild assets with the host
application's NGS build process after changing JavaScript or Sass.

## Upgrade and verify

See [Upgrade guide](docs/upgrade.md) for session configuration, release
compatibility and the remaining deployment checks.

Run the library checks from the repository root:

```sh
composer install
composer validate --strict
composer check-platform-reqs --lock
composer audit --locked
php -d error_reporting=-1 tests/smoke.php
```

The checked-in lock file provides reproducible library development and CI.
Consumer installations resolve dependencies according to their own lock files.
