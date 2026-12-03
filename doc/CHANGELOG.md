Changelog
=========

All notable changes. Versions follow the tags of
[github.com/se7enxweb/ezupdate](https://github.com/se7enxweb/ezupdate/releases).

1.1.32 (2026-12-02)
-------------------

- Fixed: On a siteaccess where ezupdate is not an active extension (an App Store front that asks it for the PHP
  binary, for one) every read of its settings wrote "Undefined group: 'ComposerSettings' in ezupdate.ini" to the
  error log. eZUpdateManager::settings() reads the settings the extension ships when the siteaccess has none, and
  the manager, the Packagist search and the job runner read ezupdate.ini through it.

1.1.30 (2026-12-01)
-------------------

- Added: Snapshots of composer.json and composer.lock (eZUpdateSnapshot): `require` and `update` take
  `--snapshot=<id>` and put the snapshot back when Composer fails; the commands `snapshot`, `snapshots` and
  `rollback <id>` (composer.json and composer.lock put back, then composer install).
- Added: Local changes of packages installed from source (composer status): `--local-changes=refuse|stash`
  stops the run or stashes them first (git stash, through git_manager); the command `local-changes`.
- Fixed: Composer runs in an installation made with composer create-project se7enxweb/exponential get the
  kernel's version as COMPOSER_ROOT_VERSION; Composer took the root for 1.0.0 and refused every package that
  requires the kernel.
- Fixed: The AfterRunCommands get --allow-root-user as root for the runnable entry points of 6.0.15
  (bin/php/ezcache.php ...) too; the cache clear after a run failed as root, and the run with it.
- Added: Guarded targeted updates (eZUpdateSnapshot::guardedUpdate, restoreTargeted, parseOperations): an update of
  given packages with their dependencies only, refused after a dry run when it would touch another installed
  package; a snapshot put back the same way instead of with composer install.
- Added: Unit tests (phpunit.xml.dist, tests/unit).


1.1.25 (2026-10-19)
-------------------

- Added: Translations in Croatian, Czech, Danish, Dutch, Italian, Norwegian, Polish, Brazilian Portuguese, Swedish and Turkish.

1.1.24 (2026-10-19)
-------------------

**The built-in package server's address is right when package.ini gives only the base.** With
`package.ini [RepositorySettings] RemotePackagesIndexURL` empty, the Package servers page built
`RemotePackagesIndexURLBase` plus `6.0/6.0.15stable`, a folder the package server does not have (its index answered
404). It now builds `6.0/6.0.15`, with the release state appended only for a release that is not stable
(`6.0/6.0.16alpha1`): `ExponentialSDK::packageServerPath()` from Exponential 6.0.15 on, the same rule on an older
kernel (`eZUpdatePackageServers::releasePath()`).

- From Exponential 6.0.15 on, the setup wizard, the kickstarter and `exp:install` also read the servers added on the
  Package servers page, after the server of `package.ini` (`package.ini [RepositorySettings]
  RemotePackagesIndexSources[]`). The user guide says so.

1.1.23 (2026-10-17)
-------------------

**Every view follows the administration's look, light and dark.** Installed packages, Find packages, a package's
page, Package servers, a server's packages, Funding and a run's page are built from the administration's shared
components (page header, cards, figures, facts, tables, badges, tags, filter bar, toolbar, chips, notices, buttons),
like the Overview since 1.1.20. They have admin4's dark mode, read in the classic admin, and pass the contrast
checks. Each page draws its title, intro and actions (downloads, the way back, packagist.org) in the shared page
header.

- The older design system `design/standard/stylesheets/ezupdate.css` is gone; what the components cannot do is
  `.a4-update-*` in `modules/update.css` (tokens only), loaded through `design.ini` and bundled by the packer. A site
  that overrode an ezupdate template with the old `.ezx-*` or `.ezupdate-*` classes loses their look.
- Composer's coloured output (a run's page, `composer show` on a package's page) uses classes instead of
  `style=""` attributes (`eZUpdateManager::ansiToHtml()`), drawn in the administration's state colours on the
  page's soft surface, so it reads in both modes and under a Content-Security-Policy of `style-src 'self'`.
  `ezupdate.js` no longer sets inline styles either.
- The copy buttons are part of the page, so nothing shifts when the script starts; the installed packages'
  filters are radio chips and toggle figures (`aria-pressed`), the output of a run is a focusable, named region,
  and every field has a label.
- Every form field and button name is unchanged. New strings ("Funding links", "Sources") in English, German,
  Spain's and Mexico's Spanish, Hebrew, Latin and Klingon.

1.1.22 (2026-10-17)
-------------------

**The Overview's new labels in Spanish, Hebrew, Latin and Klingon.** Spain's and Mexico's Spanish, Hebrew, Latin
and Klingon translate Summary and the caption of the table of packages with a newer release, so the five
catalogues are complete again. The master catalogue (`translations/untranslated`) validates against the Qt
translation schema again: 22 of its messages had no `<translation>` element.

1.1.21 (2026-10-17)
-------------------

**The Overview no longer starts Composer on every visit.** `composer --version` was run each time the Overview
(update/dashboard) was opened, and every run wrote a notice to `var/log/notice.log`. The answer is now kept in the
cache directory for `[ComposerSettings] VersionCacheTime` seconds (default one day), keyed on the binary's path,
size and time, so a new `composer.phar` is asked again at once. A failure is never kept, so the Overview still says
why Composer did not start. The cache is a cache item of its own (`ezupdate`, "Update extension cache"), cleared by
"Clear all" and `bin/php/ezcache.php --clear-id=ezupdate`; it also holds the packagist.org answers. A Composer run
that succeeds is now logged at debug level; one that fails still writes a notice.

1.1.20 (2026-10-17)
-------------------

**The Overview follows the administration's look, light and dark.** The Overview (update/dashboard) and the page
header, tabs, status badges and fetch method every view shares are built from the administration's shared
components (cards, figures, facts, tables, badges, buttons, notices), so the page has admin4's dark mode, reads in
the classic admin, and passes the contrast checks. The module's own rules are `.a4-update-*` in
`design/standard/stylesheets/modules/update.css`, loaded through `design.ini` `[StylesheetSettings]
BackendCSSFileList` (the packer bundles it). The older views keep `ezupdate.css`, whose colors now follow the
administration's tokens. No template carries a style attribute any more. The job page's live status uses the same
badge. Every form and button name is unchanged.

1.1.17 (2026-10-08)
-------------------

**composer.phar keeps to the mode limits of Exponential.** The downloaded `composer.phar` is made executable
through `eZFile::executableMode()`, so `EZP_DIR_MODE_MAX` in `config.php` narrows its 0755 (0750 under 0750 or 0770).
Without the limit, or on a kernel without the helper, it is 0755 as before.

1.1.16 (2026-10-07)
-------------------

**No deprecation entries on PHP 8.5.** The package server and the update checks call `curl_close()` only on PHP
versions before 8.0, where it still had an effect; PHP 8.5 deprecates it.

1.1.15 (2026-10-04)
-------------------

**Install updates works under open_basedir.** On a host that confines PHP to its site directory,
`is_executable('/usr/bin/setsid')` answers no although the program exists and `proc_open` may run it, so
Install updates said it could not start. setsid is now found by the kernel helper `expProcessTools` when the
kernel has one, and otherwise by running `setsid --version`.

1.1.14 (2026-10-04)
-------------------

**Clearer wording.** The Overview's status line for adding packages reads "Installing new packages"
(German: "Neue Pakete installieren") instead of "Installing", so it is not mistaken for updates.

1.1.13 (2026-10-03)
-------------------

**Install updates from the Overview.**

Added
- *Install updates*: after *Check for updates* each package that can be installed has a tick box
  (all ticked) and the button runs `composer update` for the ticked ones. It is always shown;
  disabled with an explanation while `[UpdateSettings] AllowUpdate` is `disabled`.
- *Switch on updates* / *Switch off* for users with `update/manage`: writes `AllowUpdate` to
  `settings/override/ezupdate.ini.append.php` through the kernel INI editor, asks for the
  password again when `ReauthForManage` is on, records an audit event, clears the INI cache.
- English and German strings; tests of the labelling with fixtures.

Updated
- *Kind* is decided by Composer: one `composer update --dry-run` over the outdated packages,
  parsed per package. *Can be installed*, or *Blocked by composer.json (constraint)*.
  Before, "semver-safe-update" was shown as "Within the constraint", which composer.json
  could contradict (phpunit 13.0.0 pinned, 13.4.0 out).
- *Update, dry run* is now *Preview (dry run)*; *Run again* keeps the package list.
- Packages whose composer.json version is newer than composer.lock are added to the run
  (Composer refuses a partial update otherwise).

1.1.12 (2026-10-03)
-------------------

**Every finished run says how it ended.**

Added
- A notice box at the top of the run's page (and on the Overview after *Check for
  updates*): *The installation is up to date! Update again soon to remain secure.* when
  Composer had nothing to install, update or remove; what changed (installed, updated,
  removed) after a run that did something; the exit code after a failure. It appears
  when the run ends while the page is open, too. German translation included.

1.1.11 (2026-10-03)
-------------------

**Works on hosts with open_basedir.**

Added
- *Get Composer* on the Overview: downloads the official `composer.phar` into
  `var/ezupdate/`, verified against the published SHA-256.
- Installation-local places (`var/ezupdate/`, `bin/`, root, `vendor/bin/`) are
  searched before the system ones; `PHPSearchPath[]`, `DownloadURL`, `ChecksumURL`.

Updated
- A Composer or PHP path set in `ezupdate.ini` is used although `open_basedir`
  hides it; the PHP next to the running PHP is used and its major.minor checked.
- The *Composer was not found* message lists where it looked and says what
  `open_basedir` hides.

1.1.8 (2026-10-01)
------------------

**Installed packages and a new look for every page.**

Added
- *Installed packages* (`update/installed`): `composer.json`, `composer.lock`,
  `installed.json` and the extension directories matched up, with which
  extensions `ActiveExtensions` and each siteaccess's `ActiveAccessExtensions`
  switch on. Names what does not agree: required but not installed, not in the
  lock, locked and installed versions apart, a lock older than the constraint,
  another commit than the lock, missing on disk, active but not on disk, a git
  clone where Composer installed an archive. Filters, search, sort, row details,
  the view in the address (`#issues`), JSON and CSV downloads.
- `ezupdate.php installed [--issues] [--json]` on the command line.
- The Overview's cards: installed packages, extensions, what needs attention,
  newer releases, the last run.
- Copy buttons for paths and addresses; relative times; compact download
  counts; a run's elapsed time; the terminal's *Follow*, *Wrap lines* and
  *Copy*; *Releases only* in a package's versions; `/` to search; busy states on
  slow buttons; success messages that close themselves.
- Documentation: installation, user guide, installed packages, configuration,
  command line, security, architecture, FAQ, this changelog, contributing.

Changed
- The first tab is now *Overview* (`update/dashboard`, unchanged); *Installed
  packages* opens the new view.
- Every page in one design made for admin3: panels, cards, tables that become
  cards when the content column is narrow (a container query, so it follows the
  column between the admin's side panels, not the window).
- A package's install form shows for packages packagist.org does not know too.
- All new texts in English and German.
- The license texts are Markdown (`LICENSE.md`, `doc/LICENSE.md`).

1.1.7 (2026-09-30)
------------------
- German texts for the navigation part and the Setup menu entry.

1.1.6 (2026-09-29)
------------------
- Funding: the list `composer fund` prints, in the admin and on the command
  line (`fund [--direct] [--json]`), read from the packages' metadata and their
  `.github/FUNDING.yml`.

1.1.5 (2026-09-28)
------------------
- The run page says why it cannot follow a run: signed out, refused, a server
  error, no answer; it retries what can get better.

1.1.4 (2026-09-28)
------------------
- Run again, and run a dry run for real, from a run's page and the recent runs.

1.1.3 (2026-09-28)
------------------
- A package manager: packagist.org browsing, guarded installs from dist or
  source, Composer and Exponential package servers, live output of background
  runs.

1.1.2 (2026-09-28)
------------------
- Every visible text is a translation string, with German.

1.1.1 (2026-09-28)
------------------
- The license named as GNU General Public License v2.0 (or any later version).

1.1.0 (2026-09-22)
------------------
- Runs under a persistent-worker web server.

1.0.2 (2026-09-14) and 1.0.1 (2024-11-02)
-----------------------------------------
- The first releases: Composer updates from the admin.
