<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Buyer Audit History Pack — {{ $buyer->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; }
        h1 { font-size: 17px; }
        h2 { font-size: 13px; margin-top: 14px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; }
        th { background: #f1f5f9; text-align: left; }
        .kpi { display: inline-block; margin-right: 14px; padding: 6px 10px; background: #f8fafc; border: 1px solid #cbd5e1; }
    </style>
</head>
<body>
    <h1>Buyer Quality Audit Pack — {{ $buyer->name }} ({{ $buyer->code }})</h1>
    <p>Standard: <strong>{{ $buyer->aql_standard }}</strong> | Audit Window: <strong>{{ $from_date }}</strong> to <strong>{{ $to_date }}</strong></p>

    <div>
        <span class="kpi">Inline Green: <strong>{{ $kpis['inline_green'] }}</strong></span>
        <span class="kpi">Yellow: <strong>{{ $kpis['inline_yellow'] }}</strong></span>
        <span class="kpi">Red: <strong>{{ $kpis['inline_red'] }}</strong></span>
        <span class="kpi">DHU: <strong>{{ $kpis['dhu'] }}</strong></span>
        <span class="kpi">RFT: <strong>{{ $kpis['rft_pct'] }}%</strong></span>
        <span class="kpi">CAPA Verified: <strong>{{ $kpis['capa_verified_count'] }}/{{ $kpis['capa_count'] }}</strong></span>
    </div>

    <h2>Corrective & Preventive Action (CAPA) Trail</h2>
    <table>
        <thead>
            <tr><th>Date</th><th>WS</th><th>Root Cause</th><th>Action Taken</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse($capas as $capa)
            <tr>
                <td>{{ $capa->created_at->format('d M Y H:i') }}</td>
                <td>{{ $capa->workstation?->code }}</td>
                <td>{{ $capa->root_cause_category->getLabel() }}: {{ $capa->root_cause_notes }}</td>
                <td>{{ $capa->action_taken }}</td>
                <td>{{ $capa->status->getLabel() }}</td>
            </tr>
            @empty
            <tr><td colspan="5">No CAPA records in selected window.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
