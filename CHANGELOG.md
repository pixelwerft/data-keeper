# Release Notes for Data Keeper

All notable changes to this project are documented in this file. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.6.3 - 2026-12-17

### Fixed
- «Clear change records» was always skipped with «the numbers changed» while something saved elements in the
  background – a sync, an import, a busy editor: every save writes change records, so the number counted when the job
  ran was always higher than the confirmed one. The action now removes only the records that were there when the
  dialog was shown; records written afterwards stay for the next time. It still never removes more than was shown, and
  records of entries with drafts still stay.
- The same on the *Cleanup* page: the age limits now count back from the moment the page was shown, so rows that only
  become old enough while the run waits in the queue no longer make a rule skip – they go with the next run. A rule
  that would remove more than was shown for any other reason is still skipped.

### Changed
- Confirming a run no longer fails when the numbers went down since the page was shown (something was changed or
  removed in the meantime) – for «Clear change records» and the *Cleanup* page; less than was shown is removed. The
  other actions that remove data – «Empty the trash», «Clear log files» – still want exactly the numbers that were shown.

## 1.6.2 - 2026-11-19

### Added
- Queue watch: Data Keeper says when Craft’s queue is in trouble – jobs failed, a job hangs, or jobs wait and nothing
  is being worked off (`queueWaitMinutes`, 15 by default). On the overview and the «Information» tab, in the answer to
  a remote query (`queue`) and, with the new topic «The queue is in trouble» (`notifyQueue`), in the notifications and
  at the status endpoint.
- «Files» on the «Backups» card: tick several backup files and delete them together.
- «Last measurements»: tick several measurements and delete them together (admins). The latest measurement stays.
- «Last actions»: admins can take entries out of the list, one by one or several ticked ones together. The list
  shows the last ten.

### Changed
- If a part of the overview cannot be built – the statistics, the running actions or the last actions – the page is
  shown without it and says so, instead of failing as a whole. The reason goes to the Craft log.

## 1.6.1 - 2026-11-19

### Fixed
- After an update the overview could fail with «Macro "chart" is not defined», or pages kept showing their previous
  version: Craft went on using compiled copies of the plugin's templates from the version before, because an update
  installs the template files with the older date of the release. The plugin now notices when its templates changed
  and clears the compiled templates once, by itself. (On a site that shows this with 1.6.0, updating is enough.)

## 1.6.0 - 2026-11-18

### Added
- «Statistics»: a tab on the overview with a chart per key figure – its course over 30 days, 90 days, a year or
  everything that is stored, with the limits as lines, a mark on every day a cleanup or an action removed something,
  and the change over the period in numbers and percent.
- «Compress» on the «Backups» card: packs the backups that lie in the folder as plain `.sql` files into `.sql.zip`
  files and removes the plain file once the zip was checked. The date of the backup stays, and `craft db/restore`
  takes the zip as it is.
- «Log files to keep» (`logsKeep`): log files named here – `*` stands for any characters – are never removed,
  neither by the retention rule for log files nor by «Clear» on the card.
- While an action from a card waits or runs in the queue, the overview says so, shows the progress and loads itself
  again when it is done, with the result on top. A job that keeps waiting or failed points to Craft’s queue manager.
- The dialog of «Empty the trash» says what the trash is, lists what it holds by kind of element and how many
  elements are older than the period Craft keeps them.
- The cards whose figure lies in the database carry the mark «DB».

### Changed
- **After the update remote monitoring is off** until an admin allows it on the «Information» tab or
  `allowRemoteMonitor` is set in `config/data-keeper.php`: the old name `allowRemote` – in a config file and as a
  plugin setting – is no longer read.
- «Settings» in the menu of the section is also there where settings cannot be saved (a live server, usually): the
  page then shows them read-only (Craft 5.6 and newer).
- «Send test message» moved from the overview to the «Information» tab.
- A dialog says that it is loading instead of opening as an empty box.
- In the dialog «Clear saved versions» the numbers follow the options as they are entered; «Update» is no longer
  needed there.
- A button that starts something shows at once that the click was taken and cannot be sent twice.
- The dialog of «Clear the caches» says that the files of the control panel (`cpresources`) are left alone.
- «Allow remote queries» is now called «Allow remote monitoring» – it lets a monitoring tool read what the site runs
  on and whether a key figure is a problem – and moved from the settings to the «Information» tab of the overview. It
  is kept in `storage/` next to the key, so an admin can switch it on a live server too, where settings cannot be
  saved, and it only counts for that environment.
- The setting for config files is called `allowRemoteMonitor`. Where `config/data-keeper.php` sets it, the file
  decides and the switch on the tab is not offered.
- Remote queries name the versions of the plugins without a leading «v» (`1.5.0` instead of `v1.5.0`), so they can be
  compared.
- The answer to a remote query without a key says that `X-Data-Keeper-Key` is the header to use: some web servers do
  not pass `Authorization` on to PHP.

### Fixed
- `Authorization: Bearer` is also read where the web server hands the header on as `REDIRECT_HTTP_AUTHORIZATION`.
- On a site whose front end is served elsewhere (Craft at `cms.example.com`, the site at `example.com`), the
  «Information» tab and the settings showed the address of the front end for remote queries and the status endpoint,
  which does not reach Craft. They now show the address of the control panel one is signed in to.

## 1.5.0 - 2026-11-13

### Security
- A valid key for remote queries (and a status token) could be written to Craft’s log: Craft logs the request with
  every warning and error – and with everything while dev mode is on – and does not mask the `Authorization` header.
  The key is now taken out of the request before anything is logged, and the two addresses for tools no longer throw.
  **Replace the key on the «Information» tab after updating**, and the status token if you use one.
- Remote queries take the key from a header only (`X-Data-Keeper-Key` or `Authorization: Bearer`). `?key=` is no
  longer accepted: an address ends up in the logs of web servers and proxies.
- Remote queries are only answered over HTTPS (403 `https_required` otherwise; HTTP stays possible while dev mode is
  on or with `remoteAllowHttp` in the config file) and only to GET (405 otherwise).
- The key is kept in a file of its own that only the web server’s user may read (`storage/data-keeper/remote-key.json`,
  mode 0600), no longer in the file with the measurements. An existing key is moved over.
- «A new key was generated» is only shown when the new key is really stored; if not, the page says that the old one
  still works.
- `allowRemote` only counts as on for a clear yes. Before, a string like `'false'` in a config file switched it on.
- A query parameter sent as an array (`?key[]=…`) no longer causes a server error on the two addresses for tools.
- The answers of both addresses carry `Cache-Control: no-store, private` and `X-Content-Type-Options: nosniff`.

### Added
- Admins can delete single measurements from «Last measurements» (not the latest one, which the overview shows).

### Changed
- The status endpoint takes its token from a header or from `?statusToken=`. The documented `?token=` never worked:
  Craft keeps that name for its own tokens and refuses the request. Its problems are answered as JSON too.
- The file with the measurements is replaced in one step when it changes, so a crash while writing cannot leave half
  a file.

### Fixed
- The cleanup page, the actions of the cards, the backup files and clearing saved versions now also need the
  permission to access Data Keeper. Before, the cleanup permission alone opened them by their address.

## 1.4.0 - 2026-11-13

### Added
- A key figure «Cache» on the overview: the size of Craft’s data cache (when it is kept in files), the compiled
  templates and the compiled classes, with a button that clears them. It shows «Not measured yet» until the next
  measurement.
- Every measurement of the last 31 days is kept and listed under «Last measurements» on the overview, also several on
  one day. Before, a second measurement on the same day took the place of the first. The course still shows the last
  measurement of each month.

### Changed
- Remote queries answer with a new structure (`schema` 2): `lastMeasurement` with the key figures of the last
  measurement, and `craftCms` with the versions of Craft, PHP, the database and the plugins and the updates that are
  available. What the answer held before is still there with `?details=1`, under `details`.
- The address for remote queries always answers with JSON, also when something is wrong: 403 `disabled` while «Allow
  remote queries» is switched off (before: a 404 page of the site), 401 `unauthorized` without the right key.

## 1.3.0 - 2026-11-13

### Added
- Sums below the database tables (the ones listed and, from the next measurement on, all tables) and below the file
  storage on the overview.
- Buttons on the key figure cards: clear the change records, empty the trash, clear the log files (can be switched off
  in the settings), list the backup files and delete single ones, optimize the database tables and, on MySQL and
  MariaDB, check them. Each says what it would do first and only runs after a confirmation. On the console:
  `data-keeper/maintenance`.
- Remote queries: with «Allow remote queries» switched on, `/actions/data-keeper/remote` answers with the stored
  figures as JSON for whoever sends the key of the site. The key is generated once, kept in `storage/`, and can be
  copied and replaced by admins on the new «Information» tab.
- An «Information» tab on the overview with the versions of Craft, PHP, the database and the plugin.
- A setting for the position of the section in the sidebar.
- «Remember these options as the default» when clearing the saved versions of an entry.

### Changed
- Clearing saved versions, the actions of the cards and the backup files open in a dialog on the overview instead of
  on a page of their own.
- The section sits second from the bottom of the sidebar by default.
- After saved versions were cleared, the overview shows the new numbers at once instead of the ones of the last
  measurement.
- The German interface calls the section «Data Keeper» like the other languages, with the line «Übersicht
  Datenhaushalt» below the title.
- «Largest tables» is now «Database tables (by size)», «Folders» is «File storage».

### Fixed
- Clearing the saved versions of an entry missed versions that only exist in another site than the entry’s first one.

## 1.2.1 - 2026-11-13

### Changed
- The Data Keeper section now sits at the bottom of the control panel sidebar, below Plugin Store, next to the other
  housekeeping tools – directly before User Audit when it is installed.

## 1.2.0 - 2026-11-13

### Added
- French and Italian translations.

## 1.1.0 - 2026-11-13

### Added
- An icon on every key figure card of the overview.

## 1.0.0 - 2026-11-13

First public release.

### Added
- Overview of how much the site stores and how fast it grows: database size and its largest tables, saved versions
  (and the entries with the most), change records, deleted elements, backups, logs, temporary files, image transforms
  and local asset volumes – each key figure with a level and its change since the measurement before.
- Measuring only on request (control panel, console, queue); the measurements are kept in a small file in
  `storage/data-keeper/`, not in the database.
- Retention rules for saved versions, database backups, log files, change records and any other table with a date
  column. Every rule is off by default; the *Cleanup* page shows what each would remove before anything is deleted, and
  removing needs a confirmation and runs in the queue.
- Saved versions can be removed by age (older than 1 or 2 years, freely settable) as well as by count; the newest N versions and optionally the very first one always stay. The overview shows how many versions are older than a year and two years.
- Clear the saved versions of a single entry from the list of entries with the most versions (needs the right to view and save that entry).
- Notifications for four topics (key figure too big, no measurement for a while, cleanup finished or failed, old data
  waiting) as a control panel notice, as e-mail and webhook messages (signed with an optional secret), and at a token
  protected status endpoint for monitoring tools.
- A list of the retention periods of all active rules for the privacy policy.
- Console commands `data-keeper/measure`, `cleanup`, `cleanup/list`, `run` and `status`; every cleanup on the
  console is a dry run unless `--apply` is given.
- Optional queue job `RunJob` (cleanup and measure).
- Permissions «Measure the site» and «See what a cleanup would remove, run it and clear saved versions».
- Settings page and `config/data-keeper.php` for per-environment overrides.
- English and German (`de`, `de-CH`) translations.
