<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SupermanInit extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->create('superman', function (Blueprint $table) {
            $table->increments('id');
            $table->string('serial_number');
            $table->text('superstatus')->nullable();
            $table->string('version')->nullable();
            $table->string('macosnewestversioncache')->nullable();
            $table->string('macosnewestmarketingnamecache')->nullable();
            $table->string('nextautolaunch')->nullable();

            $table->unique('serial_number');
            $table->index('superstatus');
            $table->index('version');
            $table->index('macosnewestversioncache');
            $table->index('macosnewestmarketingnamecache');
            $table->index('nextautolaunch');

        });
    }
    
    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->dropIfExists('superman');
    }
}
