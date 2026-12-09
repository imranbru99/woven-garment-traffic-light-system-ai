<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Woven TLS Quality Summary</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { font-size: 18px; margin-bottom: 2px; }
        h2 { font-size: 13px; margin-top: 16px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .green { color: #15803d; font-weight: bold; }
        .yellow { color: #b45309; font-weight: bold; }
        .red { color: #b91c1c; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Woven TLS — Quality & Production Summary</h1>
    <p>Factory: <strong>{{ $factory?->name ?? 'Factory' }}</strong> | Period: <strong>{{ $fromDate }}</strong> to <strong>{{ $toDate }}</strong> | Generated: {{ now()->format('d M Y H:i') }} ({{ config('app.timezone') }})</p>

    <h2>Line Performance Summary</h2>
    <table>
        <thead>
            <tr>
                <th>Line</th><th>Floor</th><th>Green</th><th>Yellow</th><th>Red</th>
                <th>Checked</th><th>DHU</th><th>RFT %</th><th>Target</th><th>Actual</th><th>Eff %</th><th>Downtime (m)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lines as $line)
            <tr>
                <td>{{ $line['line_code'] }} — {{ $line['line_name'] }}</td>
                <td>{{ $line['floor_name'] }}</td>
                <td class="green">{{ $line['green_count'] }}</td>
                <td class="yellow">{{ $line['yellow_count'] }}</td>
                <td class="red">{{ $line['red_count'] }}</td>
                <td>{{ $line['endline_checked'] }}</td>
                <td>{{ $line['dhu'] }}</td>
                <td>{{ $line['rft_pct'] }}%</td>
                <td>{{ $line['target_qty'] }}</td>
                <td>{{ $line['actual_qty'] }}</td>
                <td>{{ $line['efficiency_pct'] }}%</td>
                <td>{{ $line['downtime_minutes'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Top Defects (Pareto Analysis)</h2>
    <table>
        <thead>
            <tr><th>Code</th><th>Defect Name</th><th>Severity</th><th>Count</th><th>Share %</th><th>Cumulative %</th></tr>
        </thead>
        <tbody>
            @foreach($pareto as $d)
            <tr>
                <td>{{ $d['code'] }}</td>
                <td>{{ $d['name'] }}</td>
                <td>{{ strtoupper($d['severity']) }}</td>
                <td>{{ $d['count'] }}</td>
                <td>{{ $d['share_pct'] }}%</td>
                <td>{{ $d['cumulative_pct'] }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
