<?php 

/**
 * superman class
 *
 * @package munkireport
 * @author 
 **/
class Superman_controller extends Module_controller
{
	    function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }
	
    /**
     * Get superman information for serial_number
     *
     * @param string $serial serial number
     **/
    public function get_data($serial_number = '')
    {
        $result = Superman_model::select('superman.*')
        ->whereSerialNumber($serial_number)
        ->filter()
        ->limit(1)
        ->first();
        if ($result) {
            jsonView($result->toArray());
        } else {
            jsonView([]);
        }
    }

    public function get_list($column = '')
    {
        try {
            // Sanitize input
            $column = preg_replace("/[^A-Za-z0-9_\-]+/", '', $column);
            
            // Whitelist allowed columns to prevent column injection
            $allowed_columns = [
                'superstatus', 'version', 'macosnewestversioncache', 'macosnewestmarketingnamecache',
                'nextautolaunch', 'workflowzerodateautomatic', 'workflowzerodatemacosversion',
                'downloadedmacosasulabel', 'dloadedmacosasulaststartup', 'deadlinedaysfocus',
                'deadlinedayshard', 'deadlinedayssoft', 'authaskusertosavepassword',
                'installmacosmajorupgrades', 'installnonsystemupdateswithoutrestarting',
                'installrapidsecurityresponses', 'shortstatus', 'workflowtarget',
                'deadlinedayssoftdate', 'deadlinedaysharddate', 'statustimestamp',
                'schedulezerodaterelease', 'installmacosmajortarget',
                'workflowonlyddmenforcement'
            ];
            
            if (!in_array($column, $allowed_columns, true)) {
                jsonView([['label' => "Column '$column' rejected", 'count' => 0]]);
                return;
            }

            $date_columns = ['deadlinedayssoftdate', 'deadlinedaysharddate'];

            $query = Superman_model::selectRaw("superman.$column AS label, count(*) AS count")
                ->whereNotNull("superman.$column")
                ->where("superman.$column", '<>', '');

            // Pending Updates (workflowtarget) of 0 means none — omit from report widgets
            if ($column === 'workflowtarget') {
                $query->where("superman.$column", '<>', '0');
            }

            $query->filter()->groupBy("superman.$column");

            if ($column === 'shortstatus') {
                // Errors/warnings first; include Bootstrap class for the status widget.
                $rows = $query->get()->toArray();
                jsonView($this->orderShortstatusRows($rows));
                return;
            }

            if (in_array($column, $date_columns, true)) {
                $query->orderBy("superman.$column", 'desc');
            } else {
                $query->orderBy('count', 'desc')->limit(10);
            }

            jsonView($query->get()->toArray());
        } catch (Exception $e) {
            error_log('Superman get_list failed: ' . $e->getMessage());
            jsonView([['label' => 'Error', 'count' => 0]]);
        }
    }

    /**
     * Bootstrap list-group class for a shortstatus bucket (matches superman.js).
     */
    private function shortstatusClass($label)
    {
        switch ((string) $label) {
            case 'Complete':
                return 'success';
            case 'Failed':
                return 'danger';
            case 'Authentication':
            case 'Storage':
            case 'Power Required':
            case 'No User':
            case 'Check Failed':
            case 'Download Failed':
            case 'Install Failed':
            case 'Installer Failed':
                return 'warning';
            case 'Deferred':
            case 'Dialog':
            case 'Pending':
            case 'Download':
            case 'Running':
            case 'Startup':
            case 'DDM':
                return 'info';
            case 'Inactive':
            case 'Other':
            case '':
                return 'default';
            default:
                return 'info';
        }
    }

    /**
     * Sort shortstatus rows: danger → warning → info → success → default, then by count.
     */
    private function orderShortstatusRows(array $rows)
    {
        $rank = [
            'danger' => 0,
            'warning' => 1,
            'info' => 2,
            'success' => 3,
            'default' => 4,
        ];

        foreach ($rows as &$row) {
            $label = isset($row['label']) ? $row['label'] : '';
            $class = $this->shortstatusClass($label);
            $row['class'] = $class;
            $row['_rank'] = isset($rank[$class]) ? $rank[$class] : 4;
            $row['count'] = isset($row['count']) ? (int) $row['count'] : 0;
        }
        unset($row);

        usort($rows, function ($a, $b) {
            if ($a['_rank'] !== $b['_rank']) {
                return $a['_rank'] - $b['_rank'];
            }
            return $b['count'] - $a['count'];
        });

        foreach ($rows as &$row) {
            unset($row['_rank']);
        }
        unset($row);

        return $rows;
    }

    public function get_list_boolean($column = '')
    {
        try {
            // Sanitize input
            $column = preg_replace("/[^A-Za-z0-9_\-]+/", '', $column);
            
            // Whitelist allowed boolean columns to prevent column injection
            $allowed_columns = [
                'enabled', 'authaskusertosavepassword', 'installmacosmajorupgrades',
                'installnonsystemupdateswithoutrestarting', 'installrapidsecurityresponses',
                'schedulezerodaterelease', 'workflowonlyddmenforcement'
            ];
            
            if (!in_array($column, $allowed_columns, true)) {
                jsonView([['label' => "Column '$column' rejected", 'count' => 0]]);
                return;
            }
            
            // Match listing not_null_column (superman.version) so widget
            // counts agree with drill-down results.
            $base = Superman_model::query()
                ->whereNotNull('superman.version')
                ->where('superman.version', '<>', '')
                ->filter();

            $results = (clone $base)
                ->selectRaw("superman.$column AS label, count(*) AS count")
                ->whereNotNull("superman.$column")
                ->whereIn("superman.$column", [0, 1])
                ->groupBy("superman.$column")
                ->orderBy('count', 'desc')
                ->get()
                ->toArray();

            $unknown = (clone $base)
                ->whereNull("superman.$column")
                ->count();
            $results[] = ['label' => 'unknown', 'count' => $unknown];

            jsonView($results);
        } catch (Exception $e) {
            error_log('Superman get_list_boolean failed: ' . $e->getMessage());
            jsonView([['label' => 'Error', 'count' => 0]]);
        }
    }
}