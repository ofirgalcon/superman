<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class SupermanDefsNormalizeIndexes extends Migration
{
    private $tableName = 'superman';

    private $columns = [
        'deadlinedaysfocus',
        'deadlinedayshard',
        'deadlinedayssoft',
        'authaskusertosavepassword',
        'installmacosmajorupgrades',
        'installnonsystemupdateswithoutrestarting',
        'installrapidsecurityresponses',
    ];

    public function up()
    {
        $schema = Capsule::schema();

        if (!$schema->hasTable($this->tableName)) {
            return;
        }

        $existingColumns = [];
        foreach ($this->columns as $column) {
            if ($schema->hasColumn($this->tableName, $column)) {
                $existingColumns[] = $column;
            }
        }

        if (!$existingColumns) {
            return;
        }

        $schema->table($this->tableName, function (Blueprint $table) use ($existingColumns) {
            foreach ($existingColumns as $column) {
                // Drop by conventional Laravel index name if it exists.
                // If it does not exist, continue and create below.
                try {
                    $table->dropIndex([$column]);
                } catch (\Exception $e) {
                }
            }
        });

        $schema->table($this->tableName, function (Blueprint $table) use ($existingColumns) {
            foreach ($existingColumns as $column) {
                try {
                    $table->index($column);
                } catch (\Exception $e) {
                }
            }
        });
    }
    
    public function down()
    {
        // No-op: this migration only normalizes existing index definitions.
    }
}
