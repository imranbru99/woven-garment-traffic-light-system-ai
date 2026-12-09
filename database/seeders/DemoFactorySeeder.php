<?php

namespace Database\Seeders;

use App\Enums\DefectCategory;
use App\Enums\DefectSeverity;
use App\Enums\EndlineResult;
use App\Enums\GarmentType;
use App\Enums\HardwareTransportType;
use App\Enums\InspectionType;
use App\Enums\MaintenancePriority;
use App\Enums\MaintenanceStatus;
use App\Enums\RootCauseCategory;
use App\Enums\StoppageReason;
use App\Enums\TrafficLightStatus;
use App\Enums\UserRole;
use App\Models\Buyer;
use App\Models\CorrectiveAction;
use App\Models\DailyLineSummary;
use App\Models\DailyOperatorSummary;
use App\Models\DefectType;
use App\Models\EndlineInspection;
use App\Models\EndlineInspectionDefect;
use App\Models\Factory;
use App\Models\Floor;
use App\Models\HardwareDevice;
use App\Models\Holiday;
use App\Models\HourlyProductionLog;
use App\Models\InlineInspection;
use App\Models\InlineInspectionDefect;
use App\Models\Line;
use App\Models\LineAssignment;
use App\Models\LineStoppage;
use App\Models\Machine;
use App\Models\MaintenanceTicket;
use App\Models\OperationBulletin;
use App\Models\Operator;
use App\Models\Order;
use App\Models\OrderColor;
use App\Models\OrderSize;
use App\Models\Shift;
use App\Models\Style;
use App\Models\TlsRule;
use App\Models\Unit;
use App\Models\User;
use App\Models\Workstation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Realistic Woven RMG Demo Factory Seeder:
 * - 1 Factory ("Dhaka Woven Apparels Ltd"), 4 Sewing Lines, 30 Operators per Line (120 total),
 * - 30 days of Inline TLS, End-line (DHU/RFT), Hourly Production, Stoppages, Maintenance & Summary data.
 */
class DemoFactorySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleAndPermissionSeeder::class);

        $factory = Factory::firstOrCreate(
            ['code' => 'DWA-01'],
            [
                'name' => 'Dhaka Woven Apparels Ltd.',
                'timezone' => 'Asia/Dhaka',
                'default_locale' => 'en',
                'address' => 'Plot 14, Savar EPZ, Dhaka, Bangladesh',
                'is_active' => true,
            ]
        );

        // Users for all 10 roles
        $users = $this->seedUsers($factory);

        // Organization hierarchy
        $unit = Unit::withoutGlobalScopes()->firstOrCreate(
            ['factory_id' => $factory->id, 'code' => 'UNIT-A'],
            ['name' => 'Woven Sewing Unit A']
        );
        $floor = Floor::withoutGlobalScopes()->firstOrCreate(
            ['factory_id' => $factory->id, 'code' => 'FL-02'],
            ['unit_id' => $unit->id, 'name' => 'Sewing Floor 2', 'floor_number' => 2]
        );

        // Shifts & Holidays
        Shift::withoutGlobalScopes()->firstOrCreate(
            ['factory_id' => $factory->id, 'name' => 'Day Shift (08:00 - 17:00)'],
            ['start_time' => '08:00:00', 'end_time' => '17:00:00', 'break_minutes' => 60, 'working_hours' => 8.00, 'is_default' => true]
        );
        Holiday::withoutGlobalScopes()->firstOrCreate(
            ['factory_id' => $factory->id, 'holiday_date' => now()->startOfYear()->addMonths(2)->day(26)->toDateString()],
            ['name' => 'Independence Day', 'type' => 'public']
        );

        // Buyers, Styles, Orders, Operation Bulletins
        $buyersData = [
            ['code' => 'HM', 'name' => 'H&M Global', 'country' => 'Sweden', 'aql_standard' => 'AQL 2.5'],
            ['code' => 'ZARA', 'name' => 'Inditex / Zara', 'country' => 'Spain', 'aql_standard' => 'AQL 1.5'],
            ['code' => 'MS', 'name' => 'Marks & Spencer', 'country' => 'UK', 'aql_standard' => 'AQL 2.5'],
            ['code' => 'LEVI', 'name' => 'Levi Strauss', 'country' => 'USA', 'aql_standard' => 'AQL 1.5'],
        ];

        $buyers = [];
        foreach ($buyersData as $b) {
            $buyers[$b['code']] = Buyer::withoutGlobalScopes()->firstOrCreate(
                ['factory_id' => $factory->id, 'code' => $b['code']],
                $b
            );
        }

        // Default & Buyer-specific TLS Rules
        $defaultRule = TlsRule::withoutGlobalScopes()->firstOrCreate(
            ['factory_id' => $factory->id, 'buyer_id' => null, 'style_id' => null],
            [
                'name' => 'Factory Standard 7-Piece TLS Rule',
                'sample_size' => 7,
                'yellow_min_defective' => 1,
                'red_min_defective' => 2,
                'critical_defect_triggers_red' => true,
                'required_rounds_per_day' => 4,
                'green_recheck_minutes' => 120,
                'yellow_recheck_minutes' => 45,
                'red_recheck_minutes' => 20,
                'repeated_red_threshold' => 2,
                'repeated_red_window_hours' => 24,
                'escalation_l1_minutes' => 15,
                'escalation_l2_minutes' => 30,
                'require_capa_before_red_release' => true,
            ]
        );

        TlsRule::withoutGlobalScopes()->firstOrCreate(
            ['factory_id' => $factory->id, 'buyer_id' => $buyers['ZARA']->id, 'style_id' => null],
            [
                'name' => 'Zara Strict AQL 1.5 Rule (10-Piece Sample)',
                'sample_size' => 10,
                'yellow_min_defective' => 1,
                'red_min_defective' => 2,
                'critical_defect_triggers_red' => true,
                'required_rounds_per_day' => 5,
                'green_recheck_minutes' => 90,
                'yellow_recheck_minutes' => 30,
                'red_recheck_minutes' => 15,
            ]
        );

        // Defect Types (Woven Garment industry standard, EN + BN)
        $defectsCatalog = [
            ['code' => 'OS', 'name' => 'Open Seam', 'name_bn' => 'খোলা সেলাই', 'category' => DefectCategory::Stitching, 'severity' => DefectSeverity::Major],
            ['code' => 'BS', 'name' => 'Broken Stitch', 'name_bn' => 'ভাঙা স্টিচ', 'category' => DefectCategory::Stitching, 'severity' => DefectSeverity::Major],
            ['code' => 'SS', 'name' => 'Skip Stitch', 'name_bn' => 'স্কিপ স্টিচ', 'category' => DefectCategory::Stitching, 'severity' => DefectSeverity::Major],
            ['code' => 'PK', 'name' => 'Seam Puckering', 'name_bn' => 'পাকারিং / কুঁচকানো', 'category' => DefectCategory::Stitching, 'severity' => DefectSeverity::Major],
            ['code' => 'US', 'name' => 'Uneven Topstitch / SPI', 'name_bn' => 'অসমান টপস্টিচ', 'category' => DefectCategory::Stitching, 'severity' => DefectSeverity::Minor],
            ['code' => 'LT', 'name' => 'Uncut / Loose Thread', 'name_bn' => 'অতিরিক্ত সুতা', 'category' => DefectCategory::Finishing, 'severity' => DefectSeverity::Minor],
            ['code' => 'OS-ST', 'name' => 'Oil Stain / Spot', 'name_bn' => 'তেলের দাগ', 'category' => DefectCategory::Cleanliness, 'severity' => DefectSeverity::Major],
            ['code' => 'MS', 'name' => 'Measurement Out of Tolerance', 'name_bn' => 'মাপের ত্রুটি', 'category' => DefectCategory::Measurement, 'severity' => DefectSeverity::Major],
            ['code' => 'ZP', 'name' => 'Faulty Zipper / Fly', 'name_bn' => 'জিপারের ত্রুটি', 'category' => DefectCategory::Hardware, 'severity' => DefectSeverity::Critical],
            ['code' => 'BN', 'name' => 'Broken Needle / Metal Risk', 'name_bn' => 'ভাঙা সুই / ধাতব ঝুঁকি', 'category' => DefectCategory::Hardware, 'severity' => DefectSeverity::Critical],
            ['code' => 'SH', 'name' => 'Fabric Shading / Hole', 'name_bn' => 'কাপড়ে ছিদ্র / শেডিং', 'category' => DefectCategory::Fabric, 'severity' => DefectSeverity::Critical],
            ['code' => 'BT', 'name' => 'Loose Button / Wrong Care Label', 'name_bn' => 'ঢিলা বোতাম / ভুল লেবেল', 'category' => DefectCategory::Trim, 'severity' => DefectSeverity::Major],
        ];

        $defects = [];
        foreach ($defectsCatalog as $d) {
            $defects[] = DefectType::withoutGlobalScopes()->firstOrCreate(
                ['factory_id' => $factory->id, 'code' => $d['code']],
                $d
            );
        }

        // 4 Sewing Lines with distinct woven garment types
        $lineSpecs = [
            ['code' => 'L-01', 'name' => 'Line 01 — Formal Shirts', 'buyer' => 'HM', 'style_no' => 'HM-OXF-2026', 'style_name' => 'Slim Oxford Dress Shirt', 'type' => GarmentType::Shirt, 'smv' => 21.50, 'target' => 85, 'po' => 'PO-HM-88401'],
            ['code' => 'L-02', 'name' => 'Line 02 — Chino Trousers', 'buyer' => 'MS', 'style_no' => 'MS-CHN-412', 'style_name' => 'Stretch Twill Chino', 'type' => GarmentType::Trouser, 'smv' => 24.00, 'target' => 75, 'po' => 'PO-MS-77310'],
            ['code' => 'L-03', 'name' => 'Line 03 — 5-Pocket Denim', 'buyer' => 'LEVI', 'style_no' => 'LV-501-IND', 'style_name' => '5-Pocket Indigo Denim', 'type' => GarmentType::Denim, 'smv' => 28.50, 'target' => 62, 'po' => 'PO-LV-55190'],
            ['code' => 'L-04', 'name' => 'Line 04 — Woven Jackets', 'buyer' => 'ZARA', 'style_no' => 'ZR-JKT-908', 'style_name' => 'Canvas Utility Field Jacket', 'type' => GarmentType::Jacket, 'smv' => 34.00, 'target' => 50, 'po' => 'PO-ZR-66204'],
        ];

        $bdNames = [
            'Rahim Mia', 'Karim Hossain', 'Fatema Begum', 'Nasrin Akter', 'Sajib Ahmed',
            'Momena Khatun', 'Sumon Islam', 'Roksana Parvin', 'Habib Ullah', 'Shapla Rani',
            'Rubel Sheikh', 'Farhana Yasmin', 'Al-Amin Sarkar', 'Tania Sultana', 'Masud Rana',
            'Sharmin Akter', 'Jahangir Alam', 'Salma Khatun', 'Kamrul Hasan', 'Nargis Begum',
            'Sohel Mia', 'Monira Islam', 'Ashraful Haque', 'Sadia Afrin', 'Babul Chandra',
            'Nusrat Jahan', 'Mizanur Rahman', 'Hasina Akter', 'Faisal Mahmud', 'Rehena Parvin',
        ];

        $operations = [
            ['Collar Run Stitch', 'কলার রান স্টিচ', 'SNLS', true],
            ['Collar Attach to Neck', 'কলার জয়েন্ট', 'SNLS', true],
            ['Cuff Hem & Topstitch', 'কাফ টপস্টিচ', 'SNLS', false],
            ['Front Placket Stitch', 'প্লাকেট সেলাই', 'DNLS', true],
            ['Sleeve Placket & Attach', 'হাতা জয়েন্ট', 'Feed-of-Arm', true],
            ['Side Seam Felling', 'সাইড সিম', 'Feed-of-Arm', false],
            ['Pocket Crease & Attach', 'পকেট লাগানো', 'SNLS', false],
            ['Waistband Kansai Attach', 'ওয়েস্টব্যান্ড জয়েন্ট', 'Waistband', true],
            ['Zipper Fly J-Stitch', 'জিপার ফ্লাই স্টিচ', 'SNLS', true],
            ['Bottom Hemming', 'বটম হেম', 'SNLS', false],
            ['Buttonhole Making', 'বাটন হোল', 'Buttonhole', false],
            ['Bartack Stress Points', 'বারট্যাক', 'Bartack', false],
        ];

        $lines = [];
        $lineWorkstations = [];
        $lineOrders = [];
        $lineStyles = [];
        $opIndex = 1;

        foreach ($lineSpecs as $idx => $spec) {
            $line = Line::withoutGlobalScopes()->firstOrCreate(
                ['factory_id' => $factory->id, 'code' => $spec['code']],
                [
                    'floor_id' => $floor->id,
                    'name' => $spec['name'],
                    'line_chief_id' => $users['line_chief']->id,
                    'supervisor_id' => $users['supervisor']->id,
                    'layout_columns' => 6,
                ]
            );
            $lines[] = $line;

            $style = Style::withoutGlobalScopes()->firstOrCreate(
                ['factory_id' => $factory->id, 'style_no' => $spec['style_no']],
                [
                    'buyer_id' => $buyers[$spec['buyer']]->id,
                    'name' => $spec['style_name'],
                    'garment_type' => $spec['type'],
                    'smv' => $spec['smv'],
                    'season' => 'SS26',
                ]
            );
            $lineStyles[$line->id] = $style;

            $order = Order::withoutGlobalScopes()->firstOrCreate(
                ['factory_id' => $factory->id, 'po_number' => $spec['po']],
                [
                    'buyer_id' => $buyers[$spec['buyer']]->id,
                    'style_id' => $style->id,
                    'total_qty' => 25000,
                    'shipment_date' => now()->addDays(45)->toDateString(),
                    'status' => 'running',
                ]
            );
            $lineOrders[$line->id] = $order;

            OrderColor::withoutGlobalScopes()->firstOrCreate(['factory_id' => $factory->id, 'order_id' => $order->id, 'name' => 'Navy'], ['code' => 'NVY', 'hex_code' => '#1e3a8a']);
            foreach (['S', 'M', 'L', 'XL'] as $sIdx => $sizeName) {
                OrderSize::withoutGlobalScopes()->firstOrCreate(['factory_id' => $factory->id, 'order_id' => $order->id, 'name' => $sizeName], ['sort_order' => $sIdx + 1]);
            }

            LineAssignment::withoutGlobalScopes()->firstOrCreate(
                ['factory_id' => $factory->id, 'line_id' => $line->id, 'order_id' => $order->id],
                [
                    'style_id' => $style->id,
                    'assigned_date' => now()->subDays(30)->toDateString(),
                    'target_per_hour' => $spec['target'],
                    'operators_count' => 30,
                    'working_hours' => 8.00,
                    'status' => 'active',
                ]
            );

            $styleOps = [];
            foreach ($operations as $oIdx => $opData) {
                $styleOps[] = OperationBulletin::withoutGlobalScopes()->firstOrCreate(
                    ['style_id' => $style->id, 'operation_code' => 'OP-'.str_pad((string) ($oIdx + 1), 2, '0', STR_PAD_LEFT)],
                    [
                        'factory_id' => $factory->id,
                        'name' => $opData[0],
                        'name_bn' => $opData[1],
                        'sequence_no' => $oIdx + 1,
                        'machine_type' => $opData[2],
                        'smv' => round($spec['smv'] / count($operations), 2),
                        'is_critical_operation' => $opData[3],
                    ]
                );
            }

            // 30 Operators, 30 Machines, 30 Workstations per line
            $lineWorkstations[$line->id] = [];
            for ($w = 1; $w <= 30; $w++) {
                $opModel = $styleOps[($w - 1) % count($styleOps)];
                $empCode = sprintf('EMP-%04d', $opIndex);
                $mcCode = sprintf('MC-%s-%02d', $spec['code'], $w);

                $machine = Machine::withoutGlobalScopes()->firstOrCreate(
                    ['factory_id' => $factory->id, 'machine_code' => $mcCode],
                    [
                        'machine_type' => $opModel->machine_type,
                        'brand' => $w % 2 === 0 ? 'Juki' : 'Brother',
                        'model' => $opModel->machine_type === 'SNLS' ? 'DDL-8700' : 'MO-6814S',
                        'status' => 'active',
                    ]
                );

                $operator = Operator::withoutGlobalScopes()->firstOrCreate(
                    ['factory_id' => $factory->id, 'employee_code' => $empCode],
                    [
                        'name' => $bdNames[($w - 1) % count($bdNames)].' '.($idx + 1),
                        'grade' => match ($w % 4) {
                            0 => 'A+', 1 => 'A', 2 => 'B', default => 'C'
                        },
                        'default_line_id' => $line->id,
                        'joined_at' => now()->subMonths(random_int(4, 48))->toDateString(),
                        'status' => 'active',
                    ]
                );

                $wsStatus = match (true) {
                    $w === 5 && $idx < 2 => TrafficLightStatus::Red,
                    $w % 7 === 0 => TrafficLightStatus::Yellow,
                    default => TrafficLightStatus::Green,
                };

                $ws = Workstation::withoutGlobalScopes()->firstOrCreate(
                    ['factory_id' => $factory->id, 'line_id' => $line->id, 'code' => sprintf('WS-%02d', $w)],
                    [
                        'machine_id' => $machine->id,
                        'current_operator_id' => $operator->id,
                        'current_operation_id' => $opModel->id,
                        'sequence_no' => $w,
                        'grid_row' => (int) ceil($w / 6),
                        'grid_col' => (($w - 1) % 6) + 1,
                        'current_status' => $wsStatus,
                        'last_inspected_at' => now()->subMinutes(random_int(10, 80)),
                        'next_due_at' => now()->addMinutes($wsStatus === TrafficLightStatus::Red ? 15 : 90),
                        'consecutive_reds' => $wsStatus === TrafficLightStatus::Red ? 1 : 0,
                    ]
                );

                $lineWorkstations[$line->id][] = $ws;
                $opIndex++;
            }

            // Sample ESP32 light unit on workstation #1 of each line
            $firstWs = $lineWorkstations[$line->id][0];
            HardwareDevice::withoutGlobalScopes()->firstOrCreate(
                ['device_uid' => "ESP32-{$spec['code']}-WS01"],
                [
                    'factory_id' => $factory->id,
                    'workstation_id' => $firstWs->id,
                    'name' => "{$spec['code']} Station 01 Light",
                    'firmware_version' => '1.0.0',
                    'transport' => HardwareTransportType::Http,
                    'api_token_hash' => HardwareDevice::hashToken("demo-token-{$spec['code']}"),
                    'current_light_color' => $firstWs->current_status->value,
                    'is_online' => true,
                    'last_heartbeat_at' => now()->subSeconds(15),
                ]
            );
        }

        // Skip historical generation if already seeded
        if (DailyLineSummary::withoutGlobalScopes()->where('factory_id', $factory->id)->count() >= 100) {
            return;
        }

        // Generate 30 days of realistic RMG quality, production, maintenance, and summary data
        $inlineRows = [];
        $inlineDefectRows = [];
        $endlineRows = [];
        $endlineDefectRows = [];

        for ($daysAgo = 29; $daysAgo >= 0; $daysAgo--) {
            $date = now()->subDays($daysAgo);
            $dateStr = $date->toDateString();

            foreach ($lines as $line) {
                $style = $lineStyles[$line->id];
                $order = $lineOrders[$line->id];
                $wsList = $lineWorkstations[$line->id];

                $lineGreen = 0;
                $lineYellow = 0;
                $lineRed = 0;
                $lineChecked = 0;
                $lineDefective = 0;

                // Sample 12 inspections per line per day (1,440 inspections over 30 days)
                for ($i = 0; $i < 12; $i++) {
                    $ws = $wsList[($daysAgo * 3 + $i * 2) % 30];
                    $roll = (($daysAgo * 13 + $i * 7 + $line->id * 5) % 100);
                    $defective = $roll < 74 ? 0 : ($roll < 91 ? 1 : 2);
                    $status = $defective === 0 ? TrafficLightStatus::Green : ($defective === 1 ? TrafficLightStatus::Yellow : TrafficLightStatus::Red);

                    $id = (string) Str::uuid();
                    $createdAt = $date->copy()->setTime(8 + ($i % 8), ($i * 7) % 55);

                    $inlineRows[] = [
                        'id' => $id,
                        'factory_id' => $factory->id,
                        'line_id' => $line->id,
                        'workstation_id' => $ws->id,
                        'operator_id' => $ws->current_operator_id,
                        'machine_id' => $ws->machine_id,
                        'order_id' => $order->id,
                        'style_id' => $style->id,
                        'operation_bulletin_id' => $ws->current_operation_id,
                        'inspector_id' => $users['inline_qc']->id,
                        'tls_rule_id' => $defaultRule->id,
                        'inspection_type' => InspectionType::Routine->value,
                        'round_number' => ($i % 4) + 1,
                        'sample_size' => 7,
                        'checked_pieces' => 7,
                        'defective_pieces' => $defective,
                        'has_critical_defect' => false,
                        'previous_status' => TrafficLightStatus::Green->value,
                        'computed_status' => $status->value,
                        'next_due_at' => $createdAt->copy()->addMinutes($defective === 0 ? 120 : ($defective === 1 ? 45 : 20)),
                        'bundle_no' => sprintf('BDL-%d-%03d', $line->id, ($daysAgo * 10 + $i)),
                        'synced_at' => $createdAt,
                        'created_at' => $createdAt,
                    ];

                    if ($defective > 0) {
                        $dt = $defects[($daysAgo + $i + $line->id) % 8];
                        $inlineDefectRows[] = [
                            'factory_id' => $factory->id,
                            'inline_inspection_id' => $id,
                            'defect_type_id' => $dt->id,
                            'count' => $defective,
                            'severity_snapshot' => $dt->severity->value,
                            'created_at' => $createdAt,
                        ];
                    }

                    $lineChecked += 7;
                    $lineDefective += $defective;
                    if ($status === TrafficLightStatus::Green) {
                        $lineGreen++;
                    } elseif ($status === TrafficLightStatus::Yellow) {
                        $lineYellow++;
                    } else {
                        $lineRed++;
                    }
                }

                // End-line inspections (10 per line per day)
                $elPass = 0;
                $elAlter = 0;
                $elReject = 0;
                $elDefects = 0;

                for ($e = 0; $e < 10; $e++) {
                    $r = ($daysAgo * 11 + $e * 17 + $line->id * 3) % 100;
                    $res = $r < 88 ? EndlineResult::Pass : ($r < 97 ? EndlineResult::Alter : EndlineResult::Reject);
                    $dc = $res === EndlineResult::Pass ? 0 : ($res === EndlineResult::Alter ? 1 : 2);
                    $eid = (string) Str::uuid();
                    $ts = $date->copy()->setTime(9 + ($e % 8), ($e * 5) % 55);

                    $endlineRows[] = [
                        'id' => $eid,
                        'factory_id' => $factory->id,
                        'line_id' => $line->id,
                        'order_id' => $order->id,
                        'style_id' => $style->id,
                        'inspector_id' => $users['endline_qc']->id,
                        'result' => $res->value,
                        'is_recheck' => false,
                        'defect_count' => $dc,
                        'inspected_at' => $ts,
                        'created_at' => $ts,
                    ];

                    if ($dc > 0) {
                        $dt = $defects[($daysAgo + $e) % 8];
                        $endlineDefectRows[] = [
                            'factory_id' => $factory->id,
                            'endline_inspection_id' => $eid,
                            'defect_type_id' => $dt->id,
                            'count' => $dc,
                            'severity_snapshot' => $dt->severity->value,
                            'created_at' => $ts,
                        ];
                    }

                    if ($res === EndlineResult::Pass) {
                        $elPass++;
                    } elseif ($res === EndlineResult::Alter) {
                        $elAlter++;
                    } else {
                        $elReject++;
                    }
                    $elDefects += $dc;
                }

                // Hourly Production Logs (8 hours/day)
                $targetHr = match ($line->code) {
                    'L-01' => 85, 'L-02' => 75, 'L-03' => 62, default => 50
                };
                $dayTarget = $targetHr * 8;
                $dayActual = (int) round($dayTarget * (0.86 + (($daysAgo + $line->id) % 11) * 0.012));
                $eff = round((($dayActual * (float) $style->smv) / (30 * 480)) * 100, 2);

                if ($daysAgo <= 6) {
                    for ($hr = 1; $hr <= 8; $hr++) {
                        $hrActual = (int) round($dayActual / 8);
                        HourlyProductionLog::withoutGlobalScopes()->updateOrCreate(
                            ['factory_id' => $factory->id, 'line_id' => $line->id, 'production_date' => $dateStr, 'hour_slot' => $hr],
                            [
                                'order_id' => $order->id,
                                'style_id' => $style->id,
                                'target_qty' => $targetHr,
                                'actual_qty' => $hrActual,
                                'pass_qty' => $hrActual,
                                'present_operators' => 30,
                                'working_minutes' => 60,
                                'smv_earned' => round($hrActual * (float) $style->smv, 2),
                                'efficiency_pct' => $eff,
                                'recorded_by' => $users['supervisor']->id,
                            ]
                        );
                    }
                }

                $downtime = ($daysAgo + $line->id) % 4 === 0 ? 20 : 0;

                DailyLineSummary::withoutGlobalScopes()->updateOrCreate(
                    ['factory_id' => $factory->id, 'line_id' => $line->id, 'summary_date' => $dateStr],
                    [
                        'style_id' => $style->id,
                        'buyer_id' => $style->buyer_id,
                        'inline_inspections_count' => $lineGreen + $lineYellow + $lineRed,
                        'green_count' => $lineGreen,
                        'yellow_count' => $lineYellow,
                        'red_count' => $lineRed,
                        'total_checked_pieces' => $lineChecked,
                        'total_defective_pieces' => $lineDefective,
                        'endline_checked' => 10,
                        'endline_pass' => $elPass,
                        'endline_alter' => $elAlter,
                        'endline_reject' => $elReject,
                        'endline_defects' => $elDefects,
                        'dhu' => round(($elDefects / 10) * 100, 2),
                        'rft_pct' => round(($elPass / 10) * 100, 2),
                        'defect_rate_pct' => round((($elAlter + $elReject) / 10) * 100, 2),
                        'target_qty' => $dayTarget,
                        'actual_qty' => $dayActual,
                        'efficiency_pct' => $eff,
                        'downtime_minutes' => $downtime,
                    ]
                );
            }
        }

        foreach (array_chunk($inlineRows, 250) as $chunk) {
            DB::table('inline_inspections')->insert($chunk);
        }
        foreach (array_chunk($inlineDefectRows, 250) as $chunk) {
            DB::table('inline_inspection_defects')->insert($chunk);
        }
        foreach (array_chunk($endlineRows, 250) as $chunk) {
            DB::table('endline_inspections')->insert($chunk);
        }
        foreach (array_chunk($endlineDefectRows, 250) as $chunk) {
            DB::table('endline_inspection_defects')->insert($chunk);
        }

        // Seed Operator Daily Summaries for the last 14 days
        $recentOps = InlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factory->id)
            ->where('created_at', '>=', now()->subDays(14))
            ->get()
            ->groupBy(fn ($i) => $i->operator_id.'|'.$i->created_at->toDateString());

        foreach ($recentOps as $key => $group) {
            [$opId, $dStr] = explode('|', $key);
            $checked = $group->sum('checked_pieces');
            $defective = $group->sum('defective_pieces');
            DailyOperatorSummary::withoutGlobalScopes()->updateOrCreate(
                ['factory_id' => $factory->id, 'operator_id' => (int) $opId, 'summary_date' => $dStr],
                [
                    'line_id' => $group->first()->line_id,
                    'inspections_count' => $group->count(),
                    'green_count' => $group->where('computed_status', TrafficLightStatus::Green)->count(),
                    'yellow_count' => $group->where('computed_status', TrafficLightStatus::Yellow)->count(),
                    'red_count' => $group->where('computed_status', TrafficLightStatus::Red)->count(),
                    'checked_pieces' => $checked,
                    'defective_pieces' => $defective,
                    'defect_rate_pct' => $checked > 0 ? round(($defective / $checked) * 100, 2) : 0,
                ]
            );
        }

        // Seed Sample Stoppage, Maintenance Ticket & Verified CAPAs
        $firstLine = $lines[0];
        $firstWs = $lineWorkstations[$firstLine->id][4];
        LineStoppage::withoutGlobalScopes()->create([
            'factory_id' => $factory->id,
            'line_id' => $firstLine->id,
            'reason_category' => StoppageReason::MachineBreakdown,
            'reason_details' => 'Feed-of-Arm looper tension failure on WS-05',
            'started_at' => now()->subHours(4),
            'ended_at' => now()->subHours(3)->subMinutes(35),
            'duration_minutes' => 25,
            'affected_operators' => 4,
            'reported_by' => $users['supervisor']->id,
            'resolved_by' => $users['maintenance']->id,
        ]);

        MaintenanceTicket::withoutGlobalScopes()->create([
            'factory_id' => $factory->id,
            'line_id' => $firstLine->id,
            'workstation_id' => $firstWs->id,
            'machine_id' => $firstWs->machine_id,
            'priority' => MaintenancePriority::High,
            'issue_summary' => 'Skip stitch caused by worn rotary hook timing',
            'status' => MaintenanceStatus::Resolved,
            'reported_by' => $users['inline_qc']->id,
            'assigned_to' => $users['maintenance']->id,
            'reported_at' => now()->subHours(5),
            'responded_at' => now()->subHours(4)->subMinutes(52),
            'resolved_at' => now()->subHours(4)->subMinutes(30),
            'response_time_minutes' => 8,
            'repair_time_minutes' => 22,
            'resolution_notes' => 'Re-timed rotary hook and replaced DBx1 #11 needle.',
            'parts_used' => 'Organ DBx1 #11 Needle',
        ]);

        $sampleRed = InlineInspection::withoutGlobalScopes()
            ->where('factory_id', $factory->id)
            ->where('computed_status', TrafficLightStatus::Red->value)
            ->limit(4)
            ->get();

        foreach ($sampleRed as $red) {
            CorrectiveAction::withoutGlobalScopes()->create([
                'factory_id' => $factory->id,
                'inline_inspection_id' => $red->id,
                'workstation_id' => $red->workstation_id,
                'operator_id' => $red->operator_id,
                'root_cause_category' => RootCauseCategory::MachineFault,
                'root_cause_notes' => 'Upper thread tension disc loose causing skip stitches on collar run.',
                'action_taken' => 'Adjusted tension disc, re-threaded machine, checked 5 test swatches.',
                'requires_machine_check' => true,
                'status' => 'verified',
                'created_by' => $users['supervisor']->id,
                'completed_at' => now()->subHours(2),
            ]);
        }
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(Factory $factory): array
    {
        $definitions = [
            'super_admin' => ['Super Admin', 'superadmin@woventls.local', null, UserRole::SuperAdmin],
            'factory_admin' => ['Factory Admin', 'admin@woventls.local', $factory->id, UserRole::FactoryAdmin],
            'quality_manager' => ['Quality Manager', 'qm@woventls.local', $factory->id, UserRole::QualityManager],
            'production_manager' => ['Production Manager', 'pm@woventls.local', $factory->id, UserRole::ProductionManager],
            'line_chief' => ['Line Chief', 'chief@woventls.local', $factory->id, UserRole::LineChief],
            'supervisor' => ['Line Supervisor', 'supervisor@woventls.local', $factory->id, UserRole::Supervisor],
            'inline_qc' => ['Inline QC Inspector', 'inlineqc@woventls.local', $factory->id, UserRole::InlineQc],
            'endline_qc' => ['End-line QC Inspector', 'endlineqc@woventls.local', $factory->id, UserRole::EndlineQc],
            'maintenance' => ['Maintenance Mechanic', 'maintenance@woventls.local', $factory->id, UserRole::Maintenance],
            'viewer' => ['Floor TV Display', 'tv@woventls.local', $factory->id, UserRole::Viewer],
        ];

        $users = [];
        foreach ($definitions as $key => [$name, $email, $factoryId, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'factory_id' => $factoryId,
                    'name' => $name,
                    'phone' => '+88017000000'.str_pad((string) count($users), 2, '0', STR_PAD_LEFT),
                    'password' => Hash::make('password'),
                    'locale' => 'en',
                    'is_active' => true,
                ]
            );
            $user->syncRoles([$role->value]);
            $users[$key] = $user;
        }

        return $users;
    }
}
