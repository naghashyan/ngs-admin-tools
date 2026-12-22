# NGS Admin Tools development

This repository is the legacy Framework 4 Admin Tools package. Start with
[README.md](README.md) and the [upgrade guide](docs/upgrade.md). Check
`git status --short` before editing. For comparisons, use the consuming
application's locked release and inspect its framework contracts before
porting changes. The IMUSIC Framework 5 fork is a useful reference, with
different request, session and DTO contracts.

## Request flow

- Start at the consumer's module and route configuration. Trace loads and
  actions through managers, mappers and DTOs, then check the response template
  or browser hook that uses the response.
- Keep public namespaces, method signatures, DTO field names, route names and
  action payloads compatible. Preserve legacy spelling where callers use it.
- Loads and actions handle request orchestration. Managers own application
  rules. Mappers build queries and bind values at the persistence boundary.
- Enforce access on the server. Validate identifiers separately from values,
  bind query data, and escape output for the actual Smarty, HTML or JavaScript
  context. Keep export values typed according to their role.
- Keep credentials in application configuration. Exercise session changes
  with fixture keys and storage. Review login, logout, privilege checks and
  session refresh together.
- Update PHPDoc and migration notes when behavior, integration contracts or
  supported runtime versions change. Avoid broad formatting changes to legacy
  files and generated assets.

## Checks

Run the commands in the README. For dependency and runtime work, run the
smoke test and Composer platform checks on 8.4, 8.5 and 8.6. For browser changes
run the consumer's build and check the affected flow in the browser. For
database or job changes use a disposable application and schema. Report
coverage gaps and any consumer configuration or cache reset required.
