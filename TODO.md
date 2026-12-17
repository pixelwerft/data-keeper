# TODO

## Open

- [ ] Add the plugin in the Craft Console and submit it for approval (texts: `docs/store-listing.md`)
- [ ] Register the package on Packagist (optional for the Plugin Store, needed for `composer require`)

## Done

- [x] Overview with key figures, levels and growth; measuring on request (control panel, console, queue)
- [x] Opt-in retention rules with preview, dry run (console) and queue job
- [x] Saved versions: count and age mode, keep newest N plus optionally the first, clear per entry
- [x] Notifications per topic: control panel notice, e-mail, webhook, status endpoint
- [x] Translations en, de, de-CH
- [x] Tested in throwaway DDEV installs (MariaDB and PostgreSQL)
- [x] Licence: free, MIT
- [x] Icon and nav icon
- [x] Screenshots (overview, cleanup, versions, settings) with made-up data
- [x] First commit pushed to GitHub, `v1.0.0` tagged (2026-11-13)
- [x] Icons on the key figure cards of the overview, released as `v1.1.0` (2026-11-13)
- [x] Translations fr, it, released as `v1.2.0` (2026-11-13)
- [x] Card actions, dialogs, remote queries, Information tab, sidebar position, released as `v1.3.0` (2026-11-13)
- [x] Cache figure, several measurements a day, remote answer with versions and updates, released as `v1.4.0` (2026-11-13)
- [x] Remote queries hardened, access permission on every page, deleting single measurements, released as `v1.5.0` (2026-11-13)
- [x] Statistics tab, running status of actions, compressing backups, log files to keep, remote monitoring switch on the Information tab, released as `v1.6.0` (2026-11-18)
- [x] Compiled templates cleared after an update, released as `v1.6.1` (2026-11-19)
- [x] Queue watch, deleting several rows at once (backup files, measurements, last actions), an overview that survives a failing part, released as `v1.6.2` (2026-11-19)
- [x] Clearing change records works while saves happen (removes only what was shown), cleanup age limits from the moment the page was shown, released as `v1.6.3` (2026-12-17)
