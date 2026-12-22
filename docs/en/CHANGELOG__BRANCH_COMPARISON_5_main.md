# Breaking changes: 5 -> main

Compared: `5` (34d52e3) -> `main` (6ce3910), generated 2026-12-07.

## Summary

`main` targets Silverstripe CMS 6 only and drops support for CMS 4/5. The `ResetLogins` task is rewritten, and a few public methods in this module changed.

## Breaking changes

### PHP

- `Sunnysideup\CmsNiceties\Tasks\ResetLogins` is now a Symfony-console style `BuildTask` (`execute()` with `PolyOutput`). The `run($request)` method and the `$segment` config are gone. The task is now identified by `$commandName = 'resetlogins'`.
  - The `?forreal=1` URL parameter is replaced by the `--forreal` (`-r`) CLI option.
  - A real run is only possible on the command line. In a browser it is always a test run, and `--forreal` there fails.
  - Fix: update scripts, cron jobs and bookmarks to use `sake tasks:resetlogins --forreal`. (The exact sake command name is unconfirmed.)
- `LeftAndMainExtension::init()` is renamed to `onInit()`. Any code or subclass that calls or overrides `init()` on this extension must be updated.
- `CMSNicetiesLinkButton::Value()` is replaced by `getValue(): mixed`. Subclasses or callers that override `Value()` must be updated.
- `CMSNicetiesTraitForCMSLinks::CMSEditLink()` now caches the result per `ClassName_ID` for existing records in a new static `$cms_edit_link_cache`. A changed edit link within one request is not picked up (behaviour change).
- `CMSNicetiesTraitForCMSLinks::myModelAdminController()` return behaviour is the same (an object or null). The same applies to the other internal refactors.
- Namespaces of `ArrayList` and `ValidationResult` changed in the traits and `CheckboxSetFieldWithLinks`. This is only an adaptation to CMS 6.
- New `CMSMainSearchFormExtension` is applied to `CMSMain` by default. It sorts the "Page type" search dropdown alphabetically.
- `ModelAdminExtension` now creates `GridFieldSortableRows` and `GridFieldSiteTreeState` via `::create()`, so Injector overrides of them now apply.

### Configuration

- New routes and Injector overrides are added when `silverstripe/asset-admin` is installed (`_config/asset-admin-thumbnails.yml`).
  - `ThumbnailGenerator.assetadmin` and `ThumbnailGenerator.assetadminopen` are replaced with `CMSNicetiesThumbnailGenerator`.
  - The route `cms-niceties-thumbnail/$ID!/$Width!/$Height!` is registered. It could clash with a project route of the same name.
  - Fix: override the Injector entries in your own config if you use a custom thumbnail generator.
- `FileHashRepair` is enabled by default. It updates `FileHash` in `File`, `File_Live` and `File_Versions` of files that are missing when browsing the Files section, using the central `Sunnysideup\ResizeAllImages\Api\FileHasher` (new requirement: `sunnysideup/resize-all-images`). Set `Sunnysideup\CMSNiceties\Api\FileHashRepair.enabled: false` to disable it.

### Composer

- `silverstripe/cms` is now `^6.0` (was `^4.0 || ^5.0`). CMS 4 and 5 are no longer supported, and this also requires a newer PHP.
- `sunnysideup/cms-dark-theme` is now `dev-main` (was `5.x-dev`).
- `sunnysideup/resize-all-images` (`dev-main`) is a new requirement, for the shared hash fixer.
- `sunnysideup/sswebpack_engine_only` (dev) is now `dev-main` (was `5.x-dev`).
- `undefinedoffset/sortablegridfield` is now a hard requirement at `^3` (was a suggest at `^2`).
- The code now uses typed constants (`private const string`), `#[Override]` and `str_ends_with`, which need PHP 8.3 or newer (unconfirmed exact minimum).
