<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

/**
 * Remap shortstatus from SuperStatus using super's own prefixes.
 * Also split any leftover leading timestamp out of superstatus into
 * statustimestamp (older client versions left it embedded).
 */
class SupermanShortstatusRemap extends Migration
{
    private $tableName = 'superman';

    public function up()
    {
        $capsule = new Capsule();
        $conn = $capsule::connection();

        $rows = $conn->table($this->tableName)
            ->select(['id', 'superstatus', 'shortstatus', 'statustimestamp'])
            ->whereNotNull('superstatus')
            ->where('superstatus', '!=', '')
            ->get();

        foreach ($rows as $row) {
            $parsed = $this->parseSuperStatus($row->superstatus);
            $newShort = $this->deriveShortStatus($parsed['body']);

            $update = [];
            if ($newShort !== (string) $row->shortstatus) {
                $update['shortstatus'] = ($newShort === '') ? null : $newShort;
            }
            // Only rewrite stored superstatus/timestamp when a leading stamp was present.
            if ($parsed['timestamp'] !== '' && $parsed['body'] !== $row->superstatus) {
                $update['superstatus'] = $parsed['body'];
                if ($row->statustimestamp === null || $row->statustimestamp === '') {
                    $update['statustimestamp'] = $parsed['timestamp'];
                }
            }

            if ($update) {
                $conn->table($this->tableName)
                    ->where('id', $row->id)
                    ->update($update);
            }
        }
    }

    public function down()
    {
        // Data remap; previous shortstatus values are not restored.
    }

    /**
     * Split optional "Day Mon DD HH:MM:SS: " prefix from SuperStatus.
     *
     * @return array{timestamp:string,body:string}
     */
    private function parseSuperStatus($superstatus)
    {
        $superstatus = (string) $superstatus;
        if (preg_match('/^([A-Za-z]{3} [A-Za-z]{3} [0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}): (.*)$/s', $superstatus, $m)) {
            return [
                'timestamp' => $m[1],
                'body' => $m[2],
            ];
        }

        return [
            'timestamp' => '',
            'body' => $superstatus,
        ];
    }

    /**
     * Mirror scripts/superman.sh derive_short_status().
     */
    private function deriveShortStatus($status)
    {
        $status = (string) $status;
        if ($status === '') {
            return '';
        }

        if (strpos($status, 'Full super workflow complete!') !== false) {
            return 'Complete';
        }
        if (strpos($status, 'Inactive Error:') === 0) {
            return 'Failed';
        }
        if (strpos($status, 'Inactive:') === 0) {
            return 'Inactive';
        }
        if (strpos($status, 'Running:') === 0) {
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
