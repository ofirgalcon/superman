<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Remap "Dialog insufficient storage" SuperStatus rows from Dialog to Storage.
 */
class SupermanShortstatusStorage extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $conn = $capsule::connection();

        $rows = $conn->table($this->tableName)
            ->select(['id', 'superstatus', 'shortstatus'])
            ->whereNotNull('superstatus')
            ->where('superstatus', '!=', '')
            ->get();

        foreach ($rows as $row) {
            $status = (string) $row->superstatus;
            if (stripos($status, 'insufficient storage') === false) {
                continue;
            }
            if ((string) $row->shortstatus === 'Storage') {
                continue;
            }
            $conn->table($this->tableName)
                ->where('id', $row->id)
                ->update(['shortstatus' => 'Storage']);
        }
    }

    public function down()
    {
        // Data remap; previous shortstatus values are not restored.
    }
}
