<?php

return [
    'app_name' => 'Woven TLS — AI Traffic Light Quality System',
    'status' => [
        'green' => 'Green',
        'yellow' => 'Yellow',
        'red' => 'Red',
        'idle' => 'Idle',
    ],
    'severity' => [
        'minor' => 'Minor',
        'major' => 'Major',
        'critical' => 'Critical',
    ],
    'pwa' => [
        'title' => 'Inline QC Scanner',
        'scan_qr' => 'Scan Operator / Machine QR',
        'manual_code' => 'Enter Operator / Machine Code',
        'checked_pieces' => 'Checked Pieces',
        'defective_pieces' => 'Defective Pieces',
        'select_defects' => 'Tap Defect Codes',
        'add_photo' => 'Add Defect Photo',
        'bundle_no' => 'Bundle No.',
        'submit' => 'Save Inspection',
        'offline_mode' => 'Offline — Queued for Sync',
        'online_mode' => 'Online',
        'pending_sync' => 'Pending Sync',
        'sync_now' => 'Sync Now',
        'reinspection' => 'Re-inspection',
        'routine' => 'Routine Round',
    ],
    'ai' => [
        'not_enough_data' => 'Not enough data to generate a reliable AI insight yet.',
        'budget_exceeded' => 'Monthly AI budget limit reached. Core Traffic Light System remains fully operational.',
        'unavailable' => 'AI assistant is currently unavailable. Deterministic quality rules remain active.',
    ],
    'alerts' => [
        'red_raised' => 'RED FLAG at Workstation :workstation (Line :line): :defective defective pieces found. Hold bundles and log root cause.',
        'repeated_red' => 'REPEATED RED ALERT at Workstation :workstation (Line :line): :count Red events in :hours hours. Consider operator retraining or machine check.',
        'hardware_offline' => 'Hardware light :device at Workstation :workstation is OFFLINE.',
    ],
];
