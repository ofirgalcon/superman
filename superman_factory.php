<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Superman_model::class, function (Faker\Generator $faker) {
    // Match shortstatus buckets produced by Superman_model::deriveShortStatus()
    $shortStatuses = [
        'Complete',
        'Failed',
        'Inactive',
        'Pending',
        'Deferred',
        'Authentication',
        'Storage',
        'Power Required',
        'No User',
        'Check Failed',
        'Download Failed',
        'Install Failed',
        'Installer Failed',
        'Dialog',
        'Download',
        'Running',
        'Startup',
        'DDM',
        'Other',
    ];
    $shortStatus = $faker->randomElement($shortStatuses);
    $superStatusByShort = [
        'Complete' => 'Pending: Full super workflow complete! The super workflow is scheduled to automatically relaunch in 360 minutes.',
        'Failed' => 'Inactive Error: Initial startup validation failed.',
        'Inactive' => 'Inactive: Configuration mode complete. The super workflow is not scheduled to automatically relaunch. You must run super again to start a workflow.',
        'Pending' => 'Pending: Network unavailable, trying again in 60 minutes.',
        'Deferred' => 'Pending: User chose to defer for 60 minutes.',
        'Authentication' => 'Running: Dialog user authentication.',
        'Storage' => 'Running: Dialog insufficient storage.',
        'Power Required' => 'Running: Dialog power required.',
        'No User' => 'Pending: Configured authentication workflow is not currently possible, trying again in 60 minutes.',
        'Check Failed' => 'Pending: Checking for macOS software status workflow failed, trying again in 60 minutes.',
        'Download Failed' => 'Pending: Download macOS update/upgrade workflow failed, trying again in 60 minutes.',
        'Install Failed' => 'Pending: Installation of macOS update/upgrade via softwareupdate failed, trying again in 60 minutes.',
        'Installer Failed' => 'Pending: Installation of macOS installer application failed, trying again in 60 minutes.',
        'Dialog' => 'Running: Dialog user choice.',
        'Download' => 'Running: softwareupdate: Starting macOS Sequoia 15.3 download workflow.',
        'Running' => 'Running: Installation workflow.',
        'Startup' => 'Running: Startup workflow.',
        'DDM' => 'Monitoring: DDM: Enforced macOS 26.1 update.',
        'Other' => 'Unknown status string from older client.',
    ];
    $fmt = function ($weight, $from, $to, $format) use ($faker) {
        $dt = $faker->optional($weight)->dateTimeBetween($from, $to);
        return $dt ? $dt->format($format) : null;
    };

    return [
        'enabled' => $faker->boolean(85) ? 1 : 0,
        'superstatus' => $superStatusByShort[$shortStatus],
        'version' => $faker->numerify('#.#.#'),
        'macosnewestversioncache' => $faker->randomElement(['15.2', '15.3', '26.0', '26.1']),
        'macosnewestmarketingnamecache' => $faker->randomElement(['Sequoia', 'Tahoe']),
        'nextautolaunch' => $fmt(0.5, 'now', '+14 days', 'Y-m-d H:i:s'),
        'workflowzerodateautomatic' => $faker->boolean(40) ? 1 : 0,
        'workflowzerodatemacosversion' => $faker->optional(0.4)->randomElement(['15.2', '15.3', '26.0']),
        'downloadedmacosasulabel' => $faker->optional(0.3)->randomElement(['macOS Sequoia 15.3', 'macOS Tahoe 26.0', 'Security Response 15.2.1']),
        'dloadedmacosasulaststartup' => $faker->optional(0.3)->unixTime(),
        'deadlinedaysfocus' => $faker->optional(0.5)->numberBetween(1, 14),
        'deadlinedayshard' => $faker->optional(0.5)->numberBetween(7, 30),
        'deadlinedayssoft' => $faker->optional(0.5)->numberBetween(1, 7),
        'authaskusertosavepassword' => $faker->boolean(30) ? 1 : 0,
        'installmacosmajorupgrades' => $faker->boolean(50) ? 1 : 0,
        'installnonsystemupdateswithoutrestarting' => $faker->boolean(60) ? 1 : 0,
        'installrapidsecurityresponses' => $faker->boolean(70) ? 1 : 0,
        'shortstatus' => $shortStatus,
        'workflowtarget' => $faker->optional(0.4)->randomElement(['minor', 'major', 'rapid']),
        'deadlinedayssoftdate' => $fmt(0.3, 'now', '+30 days', 'Y-m-d'),
        'deadlinedaysharddate' => $fmt(0.3, '+7 days', '+60 days', 'Y-m-d'),
        'statustimestamp' => $faker->date('D M d H:i:s'),
        'schedulezerodaterelease' => $faker->boolean(70) ? 1 : 0,
        'workflowonlyddmenforcement' => $faker->boolean(20) ? 1 : 0,
        'installmacosmajortarget' => $faker->optional(0.3)->randomElement(['15', '26']),
        'superlog' => $faker->optional(0.2)->randomElement([
            'SUPER: Idle — no updates pending',
            'SUPER: Waiting for deadline',
            'SUPER: Downloading macOS update',
        ]),
    ];
});
