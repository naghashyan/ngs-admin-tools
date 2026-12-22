# Upgrading legacy NGS Admin Tools

## Runtime and package changes

The PHP support matrix covers 8.4 through 8.6. Update the web runtime and
background job CLI together. Framework 4.6 keeps the legacy NGS request and
mapper contracts and supplies Smarty 5 and scssphp 2. IMUSIC's AdminTools 2.0.1
patch used Framework 5 overrides and helped identify applicable runtime fixes
without requiring its fork. The legacy package retains its namespaces and
existing class names, including `AbsctractCmsAction`.

Composer now requires PhpSpreadsheet 5, Lcobucci JWT 5.7, PubNub 9,
PHPMailer 7, and explicit Crawler Detect and Smarty dependencies. The
notification SDK still reads `NOTIFICATION_UUID` from app configuration and
sets the SDK user ID. For spreadsheet exports, generated CSV staging files
use an empty escape character. The XLSX writer treats formula-like database
values as text.

Clear compiled Smarty templates when deploying. Smarty 5 requires explicit
registration of PHP functions used as modifiers. Update application templates
that use legacy implicit PHP modifiers or variable values in the long-form
`foreach` item attribute, and check template inheritance and CMS plugins in
the consuming application.

## Session configuration

Set `jwt-token-key` in the host application's secret configuration before
serving requests. Use a unique random secret of at least 32 bytes and share the
same value among web and worker instances of that application. Keep it out of
source control and logs. Deploy the new code and key together and have clients
clear stale session cookies and stored bearer tokens, then sign in again.

Admin cookies use Secure, HttpOnly and SameSite=Strict. Use HTTPS for
cookie-based login, including in development. API integrations can continue to
send the `imtoken` header. Use your application's configured browser origin
and review any client-side storage of bearer tokens. Tokens must have a valid
signature and match the current stored session. A signed token's expiry limits
request authorization. A registered client can refresh an expired token when
it still matches its active stored session. Registering a device without such
a token creates a new session instead of recovering one from device metadata.

Sort and filter field names use `column` or `table.column`. Use aliases for
computed fields. SQL sort directions are `ASC` and `DESC`.

## Deployment checks

The library smoke test loads PHP classes and compiles bundled templates. It
also exercises sorting, bound checkbox filters, JWT issuance and session
lookup with fixture storage, formula parsing, XLSX round-tripping, and PubNub
SDK configuration without a network call.

Run a staging acceptance pass for sign-in, failed sign-in, logout, role
permissions, normal CRUD, bulk updates and deletes, saved filters, upload
policy, exports through the job worker, SMTP, and PubNub delivery. Use the real
application routes, schema and build output. Check cross-module session
configuration and application-specific CSRF enforcement for state-changing
requests.

The repository also carries browser bundles outside Composer. In particular,
TinyMCE 5.5.1 is end-of-support and requires a consumer migration for continued
use. IMUSIC replaced it in the application. The current upstream editor has
different configuration and licensing requirements. Review the remaining
bundles and their application plugins as part of browser release acceptance.
[TinyMCE migration guide](https://www.tiny.cloud/docs/tinymce/latest/migration-from-5x-to-8x/)

Review any consuming action that passes a remote URL to `MediasManager`.
Enforce approved sources at the call site and configure outbound network
restrictions. Review any action that allows users to edit notification
templates. Smarty template authors must be trusted.

Set `MEDIA_STORE_DIR` to an existing writable directory. Keep media outside
the PHP document root or serve it through a static-only location with script
execution disabled. Attachment MIME allowlists use server-detected content
types. A route accepting attachments should specify the permitted file types.

## SQL builder contracts

`NgsCmsParamsBin` binds scalar filter values and uses one placeholder per
`IN` or `NOT IN` value. Empty lists and malformed comparisons are rejected.
Use plain or individually backtick-quoted identifiers for search fields and
filters, with an optional table qualifier. For computed fields, select a
named alias in the application's mapper or rule definition. A filter
containing both top-level OR and AND groups keeps the AND constraints, including
bulk selection and protected-row exclusions. A bulk deletion without any
filter returns failure.

Keep SQL expressions for projections, joins, grouping, and extra rule
conditions in trusted PHP code or deployer-managed rule definitions. Pass
request data through filter values or prepared statement bindings. The
Framework 4.6 `AbstractMysqlMapper::deleteByPKs()` helper concatenates IDs.
This package's rule mapper overrides it with a bound implementation.
Applications calling the framework helper on their own mappers should review
those callers independently.

`tests/smoke.php` checks SQL generation and binding order on every supported PHP
version. The same suite can run against an explicitly selected disposable local
MariaDB socket by setting `NGS_SQL_TEST_LOCAL_SOCKET` and
`pdo_mysql.default_socket`. That mode connects as root and uses temporary
tables for verification. Use a disposable instance with networking disabled.

## Extending the CMS templates

Bundled views escape record values, labels, and quoted attributes. Move
intentional markup into a Smarty block override or another code-owned
template. Keep dynamic JavaScript template placeholders in HTML text or
quoted attributes. Use DOM properties for URLs and event bindings. The
`ngsList` plugin's explicit `with_tags` option and add/edit load's
`getCustomParamsForTemplateRender()` remain markup extension points. Pass
only trusted HTML through them.

Form and tab plugins scope their variables to the active block. Custom
plugins should pair `addPluginVariables()` with
`deletePluginVariables()` when their block closes. Verify applications
that extend the list, main shell, form, or rules templates because those
overrides can still contain their own rendering logic.

The number field's `additional_html_after_input` parameter also accepts
trusted template markup. Validator messages render text and preserve the
bold field-name emphasis used by the built-in validators.
