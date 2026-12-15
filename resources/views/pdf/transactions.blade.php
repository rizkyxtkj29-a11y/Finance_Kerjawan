<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #172B4D; }
        h2 { margin: 0 0 4px 0; color: #172B4D; }
        .meta { font-size: 9px; color: #64748B; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background: #172B4D; color: #FFFFFF; }
        .right { text-align: right; }
    </style>
</head>
<body>
@php use App\Support\FinanceFormat; @endphp
<h2>Daftar Transaksi Keuangan — {{ \App\Models\Setting::getValue('bumk_name', 'BUMKalurahan Triharjo') }}</h2>
<div class="meta">Dicetak pada: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>

<table>
    <thead>
        <tr>
            <th>Tanggal</th>
            <th>No. Transaksi</th>
            <th>Jenis</th>
            <th>Kategori</th>
            <th>Unit</th>
            <th>Akun</th>
            <th>Sumber/Penerima</th>
            <th class="right">Nominal</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($transactions as $tx)
            <tr>
                <td>{{ FinanceFormat::date($tx->transaction_date) }}</td>
                <td>{{ $tx->transaction_number }}</td>
                <td>{{ strtoupper($tx->type) }}</td>
                <td>{{ $tx->category?->name ?? '-' }}</td>
                <td>{{ $tx->unit?->name ?? 'Umum' }}</td>
                <td>{{ $tx->account?->name }}</td>
                <td>{{ $tx->counterparty ?: '-' }}</td>
                <td class="right">{{ FinanceFormat::idr($tx->amount) }}</td>
                <td>{{ strtoupper($tx->status) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
</body>
</html>
