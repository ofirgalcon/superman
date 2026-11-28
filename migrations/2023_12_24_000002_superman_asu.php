<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SupermanASU extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->string('downloadedmacosasulabel')->nullable();
            $table->string('dloadedmacosasulaststartup')->nullable();
                    
            $table->index('downloadedmacosasulabel');
            $table->index('dloadedmacosasulaststartup');
        });
    }
    
    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropColumn('downloadedmacosasulabel');
            $table->dropColumn('dloadedmacosasulaststartup');
        });
    }
}
