<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #172B4D; }
        .header { border-bottom: 2px solid #1E90FF; padding-bottom: 8px; margin-bottom: 14px; }
        h2 { margin: 0; font-size: 16px; }
        h3 { margin: 16px 0 6px 0; font-size: 13px; color: #1E90FF; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 6px 8px; }
        th { background: #F1F5F9; text-align: left; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
    </style>
</head>
<body>
@php use App\Support\FinanceFormat; @endphp
<div class="header">
    @if(extension_loaded('gd') && file_exists(public_path('images/logo-kerjawan.png')))
        <img src="{{ public_path('images/logo-kerjawan.png') }}" alt="Logo Kerjawan" style="height: 28px; margin-bottom: 6px;">
    @else
        <div style="font-size: 13px; font-weight: bold; color: #1E90FF; margin-bottom: 4px;">FIN <span style="color: #EB6081;">KERJAWAN</span></div>
    @endif
    <h2>Laporan Keuangan — {{ \App\Models\Setting::getValue('bumk_name', 'BUMKalurahan Triharjo') }}</h2>
    <div>Periode: {{ FinanceFormat::date($period['start']) }} s/d {{ FinanceFormat::date($period['end']) }}
        @if($unit) &bull; Unit: {{ $unit->name }} @endif
    </div>
</div>

<h3>1. Laporan Laba Rugi</h3>
<table>
    <tr><td>Total Pendapatan</td><td class="right bold">{{ FinanceFormat::idr($statement['revenue']) }}</td></tr>
    <tr><td>Harga Pokok Penjualan (HPP)</td><td class="right">({{ FinanceFormat::idr($statement['cogs']) }})</td></tr>
    <tr><td class="bold">Laba Kotor</td><td class="right bold">{{ FinanceFormat::idr($statement['gross_profit']) }}</td></tr>
    <tr><td>Biaya Operasional</td><td class="right">({{ FinanceFormat::idr($statement['operating_expense']) }})</td></tr>
    <tr><td>Biaya Lainnya</td><td class="right">({{ FinanceFormat::idr($statement['other_expense']) }})</td></tr>
    <tr><td class="bold">Laba / Rugi Bersih</td><td class="right bold">{{ FinanceFormat::idr($statement['net_profit']) }}</td></tr>
</table>

<h3>2. Laporan Arus Kas</h3>
<table>
    <tr><td>Saldo Awal Periode</td><td class="right">{{ FinanceFormat::idr($cashFlow['opening_balance']) }}</td></tr>
    <tr><td>Kas Masuk</td><td class="right">{{ FinanceFormat::idr($cashFlow['cash_in']) }}</td></tr>
    <tr><td>Kas Keluar</td><td class="right">({{ FinanceFormat::idr($cashFlow['cash_out']) }})</td></tr>
    <tr><td class="bold">Arus Kas Bersih</td><td class="right bold">{{ FinanceFormat::idr($cashFlow['net_cash_flow']) }}</td></tr>
    <tr><td class="bold">Saldo Akhir Periode</td><td class="right bold">{{ FinanceFormat::idr($cashFlow['ending_balance']) }}</td></tr>
</table>

<h3>3. Ringkasan Per Unit Usaha</h3>
<table>
    <thead>
        <tr>
            <th>Unit Usaha</th>
            <th class="right">Pendapatan</th>
            <th class="right">Pengeluaran</th>
            <th class="right">Laba / Rugi</th>
            <th class="right">Kontribusi</th>
        </tr>
    </thead>
    <tbody>
        @foreach($unitPerformance as $row)
            <tr>
                <td>{{ $row['unit']->name }}</td>
                <td class="right">{{ FinanceFormat::idr($row['income']) }}</td>
                <td class="right">{{ FinanceFormat::idr($row['expense']) }}</td>
                <td class="right bold">{{ FinanceFormat::idr($row['net_profit']) }}</td>
                <td class="right">{{ $row['contribution_percent'] }}%</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
