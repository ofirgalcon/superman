<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Add WorkflowOnlyDDMEnforcement and remap shortstatus for 6.x Monitoring:/DDM.
 */
class SupermanDdmAndShortstatus extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->boolean('workflowonlyddmenforcement')->nullable();
            $table->index('workflowonlyddmenforcement', 'superman_workflowonlyddmenforcement_index');
        });

        $conn = $capsule::connection();
        $rows = $conn->table($this->tableName)
            ->select(['id', 'superstatus', 'shortstatus'])
            ->whereNotNull('superstatus')
            ->where('superstatus', '!=', '')
            ->get();

        foreach ($rows as $row) {
            $newShort = $this->deriveShortStatus((string) $row->superstatus);
            if ($newShort === '' || $newShort === (string) $row->shortstatus) {
                continue;
            }
            $conn->table($this->tableName)
                ->where('id', $row->id)
                ->update(['shortstatus' => $newShort]);
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->table($this->tableName, function (Blueprint $table) {
            $table->dropIndex('superman_workflowonlyddmenforcement_index');
            $table->dropColumn('workflowonlyddmenforcement');
        });
    }

    /**
     * Mirror Superman_model::deriveShortStatus().
     */
    private function deriveShortStatus($status)
    {
        $status = (string) $status;
        if ($status === '') {
            return '';
        }

        if (preg_match('/^([A-Za-z]{3} [A-Za-z]{3} [0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}): (.*)$/s', $status, $m)) {
            $status = $m[2];
        }
        if ($status === '') {
            return '';
        }

        if (strpos($status, 'Full super workflow complete!') !== false) {
            return 'Complete';
        }

        if (strpos($status, 'Configured authentication workflow is not currently possible') !== false) {
            return 'No User';
        }
        if (strpos($status, 'Checking for macOS software status workflow failed') !== false
            || strpos($status, 'Checking for Apple software updates workflow failed') !== false
        ) {
            return 'Check Failed';
        }
        if (strpos($status, 'Download macOS update/upgrade workflow failed') !== false) {
            return 'Download Failed';
        }
        if (strpos($status, 'Installation of macOS update/upgrade via softwareupdate failed') !== false
            || strpos($status, 'macOS update/upgrade workflow failed') !== false
            || strpos($status, 'Enforced macOS update workflow failed') !== false
        ) {
            return 'Install Failed';
        }
        if (strpos($status, 'Installation of macOS installer application failed') !== false
            || strpos($status, 'Installation of macOS major upgrade via installer application failed') !== false
        ) {
            return 'Installer Failed';
        }

        if (strpos($status, 'Monitoring:') === 0
            || strpos($status, 'Enforced macOS') !== false
        ) {
            return 'DDM';
        }

        if (strpos($status, 'Inactive Error:') === 0) {
            return 'Failed';
        }
        if (strpos($status, 'Inactive:') === 0) {
            return 'Inactive';
        }
        if (strpos($status, 'Running:') === 0) {
            if (stripos($status, 'insufficient storage') !== false) {
                return 'Storage';
            }
            if (strpos($status, 'Dialog user authentication') !== false) {
                return 'Authentication';
            }
            if (strpos($status, 'Dialog power required') !== false) {
                return 'Power Required';
            }
            if (strpos($status, 'Dialog') !== false) {
                return 'Dialog';
            }
            if (strpos($status, 'Startup workflow') !== false) {
                return 'Startup';
            }
            if (stripos($status, 'download') !== false) {
                return 'Download';
            }
            return 'Running';
        }
        if (strpos($status, 'Pending:') === 0) {
            if (strpos($status, 'User chose to defer') !== false
                || strpos($status, 'automatically chose to defer') !== false
                || strpos($status, 'Automatic user focus deferral') !== false
                || strpos($status, 'Automatic deferred start') !== false
                || strpos($status, 'schedule workflow active deferral') !== false
            ) {
                return 'Deferred';
            }
            if (stripos($status, 'authentication') !== false) {
                return 'Authentication';
            }
            return 'Pending';
        }

        if (preg_match('/fail|unavailable|Error:/i', $status)) {
            return 'Failed';
        }
        if (stripos($status, 'authentication') !== false) {
            return 'Authentication';
        }
        if (stripos($status, 'insufficient storage') !== false) {
            return 'Storage';
        }
        if (stripos($status, 'power required') !== false) {
            return 'Power Required';
        }
        if (strpos($status, 'Dialog') !== false) {
            return 'Dialog';
        }
        if (stripos($status, 'defer') !== false) {
            return 'Deferred';
        }
        if (stripos($status, 'download') !== false) {
            return 'Download';
        }
        if (strpos($status, 'Startup workflow') !== false) {
            return 'Startup';
        }

        return 'Other';
    }
}
