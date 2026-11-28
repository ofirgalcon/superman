<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SupermanAdd extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->string('workflowzerodateautomatic')->nullable();
            $table->string('workflowzerodatemacosversion')->nullable();
                    
            $table->index('workflowzerodateautomatic');
            $table->index('workflowzerodatemacosversion');
        });
    }
    
    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropColumn('workflowzerodateautomatic');
            $table->dropColumn('workflowzerodatemacosversion');
        });
    }
}
