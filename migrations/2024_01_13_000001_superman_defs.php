<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SupermanDefs extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->integer('deadlinedaysfocus')->nullable();
            $table->integer('deadlinedayshard')->nullable();
            $table->integer('deadlinedayssoft')->nullable();
            $table->boolean('authaskusertosavepassword')->nullable();
            $table->boolean('installmacosmajorupgrades')->nullable();
            $table->boolean('installnonsystemupdateswithoutrestarting')->nullable();
            $table->boolean('installrapidsecurityresponses')->nullable();
                    
            $table->index('deadlinedaysfocus');
            $table->index('deadlinedayshard')->nullable();
            $table->index('deadlinedayssoft')->nullable();
            $table->index('authaskusertosavepassword')->nullable();
            $table->index('installmacosmajorupgrades')->nullable();
            $table->index('installnonsystemupdateswithoutrestarting')->nullable();
            $table->index('installrapidsecurityresponses')->nullable();
        });
    }
    
    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropColumn('deadlinedaysfocus');
            $table->dropColumn('deadlinedayshard');
            $table->dropColumn('deadlinedayssoft');
            $table->dropColumn('authaskusertosavepassword');
            $table->dropColumn('installmacosmajorupgrades');
            $table->dropColumn('installnonsystemupdateswithoutrestarting');
            $table->dropColumn('installrapidsecurityresponses');
        });
    }
}



