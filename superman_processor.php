<?php

use munkireport\processors\Processor;

class Superman_processor extends Processor
{
    public function run($data)
    {
        $modelData = ['serial_number' => $this->serial_number];

        // Define boolean fields (nullable columns)
        $booleanFields = [
            'enabled',
            'authaskusertosavepassword',
            'installmacosmajorupgrades',
            'installnonsystemupdateswithoutrestarting',
            'installrapidsecurityresponses',
            'schedulezerodaterelease',
            'workflowonlyddmenforcement'
        ];

        // Define integer fields (nullable columns)
        $integerFields = [
            'deadlinedaysfocus',
            'deadlinedayshard',
            'deadlinedayssoft'
        ];

		// Parse data
        $sep = ' = ';
		foreach(explode(PHP_EOL, $data) as $line) {
            if($line){
                $parts = explode($sep, $line, 2);
                $key = isset($parts[0]) ? trim($parts[0]) : '';
                $val = isset($parts[1]) ? trim($parts[1]) : '';
                
                // Skip if key is empty
                if (empty($key)) {
                    continue;
                }
                
                // Handle boolean fields. Do not use empty($val): PHP empty('0') is true.
                if (in_array($key, $booleanFields)) {
                    if ($val === '') {
                        $modelData[$key] = null;
                    } else {
                        // Convert string to boolean (1 or 0)
                        $modelData[$key] = ($val === '1' || $val === 'true' || $val === 'True') ? 1 : 0;
                    }
                }
                // Handle integer fields (same empty('0') pitfall)
                else if (in_array($key, $integerFields)) {
                    if ($val === '') {
                        $modelData[$key] = null;
                    } else {
                        $modelData[$key] = intval($val);
                    }
                }
                // Decode base64 encoded log
                else if ($key === 'superlog' && !empty($val)) {
                    $decoded = base64_decode($val, true);
                    if ($decoded !== false) {
                        $modelData[$key] = $decoded;
                    } else {
                        // If decoding fails, store as-is (backward compatibility)
                        $modelData[$key] = $val;
                    }
                } else {
                    $modelData[$key] = $val;
                }
            }
		} //end foreach explode lines

        // Set null for any fillable column not in this submission (so DB reflects only what client reported)
        $fillable = (new Superman_model)->getFillable();
        foreach ($fillable as $col) {
            if ($col === 'serial_number') {
                continue;
            }
            if (! array_key_exists($col, $modelData)) {
                $modelData[$col] = null;
            }
        }

        // shortstatus is derived server-side from superstatus (ignore client-sent value).
        $superstatus = isset($modelData['superstatus']) ? (string) $modelData['superstatus'] : '';
        $short = Superman_model::deriveShortStatus($superstatus);
        $modelData['shortstatus'] = ($short === '') ? null : $short;

        Superman_model::updateOrCreate(
            ['serial_number' => $this->serial_number], $modelData
        );
        
        return $this;
    }   
}
