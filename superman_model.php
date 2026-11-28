<?php

use munkireport\models\MRModel as Eloquent;

class Superman_model extends Eloquent
{
    protected $table = 'superman';

    protected $hidden = ['id', 'serial_number'];

    protected $fillable = [
      'serial_number',
      'enabled',
      'superstatus',
      'version',
      'macosnewestversioncache',
      'macosnewestmarketingnamecache',
      'nextautolaunch',
      'workflowzerodateautomatic',
      'workflowzerodatemacosversion',
      'downloadedmacosasulabel',
      'dloadedmacosasulaststartup',
      'deadlinedaysfocus',
      'deadlinedayshard',
      'deadlinedayssoft',
      'authaskusertosavepassword',
      'installmacosmajorupgrades',
      'installnonsystemupdateswithoutrestarting',
      'installrapidsecurityresponses',
      'shortstatus',
      'workflowtarget',
      'deadlinedayssoftdate',
      'deadlinedaysharddate',
      'statustimestamp',
      'schedulezerodaterelease',
      'installmacosmajortarget',
      'superlog'
    ];
}

