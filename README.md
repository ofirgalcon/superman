S.U.P.E.R.M.A.N. Module
=======================

Reports [S.U.P.E.R.M.A.N. (super)](https://github.com/Macjutsu/super) macOS update enforcement status, workflow targets, deadlines, and related prefs. Module source: [ofirgalcon/superman](https://github.com/ofirgalcon/superman).

Compatible with super **5.x** and **6.x** (paths, BSI key rename, Apple Zero Date / SOFA default, DDM monitoring).

Data can be viewed under the Superman tab on the client details page, the Superman listing, or Superman report widgets.

## Installation

This module reports on an existing [super](https://github.com/Macjutsu/super) installation; it does not install super.

1. Install as `ofirgalcon/superman` into `local/modules/superman` (or via Composer, copy/link it into `local/modules/superman` or add its vendor path to `MODULE_SEARCH_PATHS` — stock MunkiReport 5 does not scan `vendor/ofirgalcon` by default). Add `superman` to `MODULES` in `.env` and run `php please migrate` (current migrations add the DDM fields and the short-status backfill).
2. Rebuild/reinstall the MunkiReport client package so Macs download the preflight collector (script version 18). Server deploy alone does not update existing Macs.
3. Verify after a check-in: the Superman tab/listing shows version and status. Rows without a version are excluded from the listing.

## Table Schema

* enabled - BOOLEAN - Installed and LaunchDaemon loaded, unless `NextAutoLaunch` is `FALSE`/`false` (relaunch disabled). Empty schedule still counts as On (matches super-starter). A populated report also requires the LaunchDaemon plist on disk; collection still runs when only MDM Managed Preferences exist (common before first run). Without local or managed Super preferences the collector writes an empty report (not Off), and rows without a version are excluded from the listing.
* superstatus - TEXT - Full status payload
* shortstatus - VARCHAR(255) - Derived server-side from SuperStatus (Complete, Failed, Inactive, Pending, Deferred, Authentication, Storage, Power Required, No User, Check Failed, Download Failed, Install Failed, Installer Failed, Dialog, Download, Running, Startup, DDM, Other)
* version - VARCHAR(255) - Superman version
* macosnewestversioncache - VARCHAR(255) - Newest macOS version (prefs cache or SOFA feed fallback on 6.x)
* macosnewestmarketingnamecache - VARCHAR(255) - Newest macOS marketing name (prefs cache or SOFA feed fallback on 6.x)
* nextautolaunch - VARCHAR(255) - Next auto launch
* workflowzerodateautomatic - VARCHAR(255) - Workflow zero date (automatic start/release)
* workflowzerodatemacosversion - VARCHAR(255) - Legacy 5.x zero-date macOS version (not written on 6.x)
* downloadedmacosasulabel - VARCHAR(255) - Downloaded macOS label (`MacOSMSULabelDownloaded` / installer / legacy ASU)
* dloadedmacosasulaststartup - VARCHAR(255) - Legacy 5.x downloaded-ASU last startup (not written on 6.x)
* deadlinedaysfocus - INTEGER - Focus deadline days
* deadlinedayshard - INTEGER - Hard deadline days
* deadlinedayssoft - INTEGER - Soft deadline days
* deadlinedaysharddate - VARCHAR(255) - Hard deadline date (`DeadlineDateHard`, else Super `DeadlineDaysHardDate`, else zero date + `DeadlineDaysHard`)
* deadlinedayssoftdate - VARCHAR(255) - Soft deadline date (`DeadlineDateSoft`, else Super `DeadlineDaysSoftDate`, else zero date + `DeadlineDaysSoft`)
* authaskusertosavepassword - BOOLEAN - Ask user to save password
* installmacosmajorupgrades - BOOLEAN - Install macOS major upgrades
* installnonsystemupdateswithoutrestarting - BOOLEAN - Install non-system updates without restarting
* installrapidsecurityresponses - BOOLEAN - Install BSI updates (`InstallMacOSBSIUpdates`, legacy `InstallRapidSecurityResponses`)
* workflowtarget - VARCHAR(255) - Pending workflow target / updates
* statustimestamp - VARCHAR(255) - Last run / status timestamp
* schedulezerodaterelease - BOOLEAN - Apple Zero Date (5.x `ScheduleZeroDateRelease`; 6.x inverted `ScheduleZeroDateDisableSOFA`, else ON when SuperVersion is 6.x)
* workflowonlyddmenforcement - BOOLEAN - Wait for enforced macOS update declaration only (`WorkflowOnlyDDMEnforcement`)
* installmacosmajortarget - INTEGER - Major version target
* superlog - TEXT - Filtered Superman log excerpt (from the last `SUPER STARTUP` marker, capped at 60,000 bytes; empty if the log or marker is unreadable) — not the full log file
