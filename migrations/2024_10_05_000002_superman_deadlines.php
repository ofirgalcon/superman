<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SupermanDeadlines extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->string('deadlinedaysharddate')->nullable();
            $table->string('deadlinedayssoftdate')->nullable();
                    
            $table->index('deadlinedaysharddate');
            $table->index('deadlinedayssoftdate');
        });
    }
    
    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropColumn('deadlinedaysharddate');
            $table->dropColumn('deadlinedayssoftdate');
        });
    }
}
