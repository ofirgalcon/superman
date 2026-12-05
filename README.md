S.U.P.E.R.M.A.N. Module
=======================

Reports [S.U.P.E.R.M.A.N. (super)](https://github.com/Macjutsu/super) macOS update enforcement status, workflow targets, deadlines, and related prefs. Module source: [ofirgalcon/superman](https://github.com/ofirgalcon/superman).

Data can be viewed under the Superman tab on the client details page, the Superman listing, or Superman report widgets.

## Table Schema

* enabled - BOOLEAN - Installed and LaunchDaemon loaded, unless `NextAutoLaunch` is `FALSE`/`false` (relaunch disabled). Empty schedule still counts as On (matches super-starter).
* superstatus - TEXT - Full status payload
* shortstatus - VARCHAR(255) - Derived server-side from SuperStatus (Complete, Failed, Inactive, Pending, Deferred, Authentication, Storage, Power Required, No User, Check Failed, Download Failed, Install Failed, Installer Failed, Dialog, Download, Running, Startup, Other)
* version - VARCHAR(255) - Superman version
* macosnewestversioncache - VARCHAR(255) - Newest macOS version cache
* macosnewestmarketingnamecache - VARCHAR(255) - Newest macOS marketing name cache
* nextautolaunch - VARCHAR(255) - Next auto launch
* workflowzerodateautomatic - VARCHAR(255) - Workflow zero date (automatic)
* workflowzerodatemacosversion - VARCHAR(255) - Workflow zero date macOS version
* downloadedmacosasulabel - VARCHAR(255) - Downloaded macOS ASU label
* dloadedmacosasulaststartup - VARCHAR(255) - Downloaded macOS ASU last startup
* deadlinedaysfocus - INTEGER - Focus deadline days
* deadlinedayshard - INTEGER - Hard deadline days
* deadlinedayssoft - INTEGER - Soft deadline days
* deadlinedaysharddate - VARCHAR(255) - Hard deadline date
* deadlinedayssoftdate - VARCHAR(255) - Soft deadline date
* authaskusertosavepassword - BOOLEAN - Ask user to save password
* installmacosmajorupgrades - BOOLEAN - Install macOS major upgrades
* installnonsystemupdateswithoutrestarting - BOOLEAN - Install non-system updates without restarting
* installrapidsecurityresponses - BOOLEAN - Install Rapid Security Responses
* workflowtarget - VARCHAR(255) - Pending workflow target / updates
* statustimestamp - VARCHAR(255) - Last run / status timestamp
* schedulezerodaterelease - BOOLEAN - Use Apple zero-date release schedule
* installmacosmajortarget - INTEGER - Major version target
* superlog - TEXT - Superman log content
