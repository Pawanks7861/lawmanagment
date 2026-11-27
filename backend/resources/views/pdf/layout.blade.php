<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $reportTitle ?? 'Advocate Suite' }}</title>
    <style>
        @page { margin: 24mm 18mm 20mm 18mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #211C19; margin: 0; }
        .header { border-bottom: 3px solid #B58A49; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { color: #B58A49; font-size: 10px; letter-spacing: 1px; text-transform: uppercase; }
        .chamber-name { font-size: 18px; font-weight: bold; color: #211C19; margin: 4px 0; }
        .chamber-meta { font-size: 10px; color: #5C534A; line-height: 1.4; }
        .report-title { font-size: 14px; font-weight: bold; color: #211C19; margin: 12px 0 8px; }
        .meta-row { font-size: 9px; color: #80796F; margin-bottom: 14px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #211C19; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; }
        table.data td { border-bottom: 1px solid #E8E0D5; padding: 6px 8px; vertical-align: top; }
        .totals { margin-top: 12px; text-align: right; }
        .gold { color: #B58A49; font-weight: bold; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; font-size: 8px; color: #80796F; border-top: 1px solid #E8E0D5; padding-top: 6px; }
        .section { margin-bottom: 12px; }
        .label { color: #80796F; font-size: 9px; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">Advocate Suite</div>
        <div class="chamber-name">{{ $chamber->name }}</div>
        <div class="chamber-meta">
            @if($chamber->address){{ $chamber->address }}<br>@endif
            @if($chamber->city || $chamber->state)
                {{ trim(implode(', ', array_filter([$chamber->city, $chamber->state, $chamber->pin_code]))) }}<br>
            @endif
            @if($chamber->phone)Phone: {{ $chamber->phone }}@endif
            @if($chamber->email) &nbsp;|&nbsp; {{ $chamber->email }}@endif
        </div>
    </div>

    <div class="report-title">{{ $reportTitle ?? 'Report' }}</div>
    <div class="meta-row">
        Generated {{ $generatedAt }}@if(!empty($generatedBy)) &middot; {{ $generatedBy }}@endif
    </div>

    @yield('content')

    <div class="footer">
        Confidential chamber record &middot; {{ $chamber->name }} &middot; Advocate Suite
    </div>
</body>
</html>