<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #172B4D; }
        .header { border-bottom: 2px solid #1E90FF; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #172B4D; }
        .subtitle { font-size: 11px; color: #64748B; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td { padding: 6px 4px; border-bottom: 1px solid #E2E8F0; }
        .label { width: 35%; color: #475569; font-weight: bold; }
        .amount-box { margin-top: 16px; padding: 12px; background: #F7F9FC; border: 1px solid #CBD5E1; font-size: 16px; font-weight: bold; }
        .signatures { margin-top: 40px; width: 100%; }
        .signatures td { border: none; text-align: center; width: 50%; padding-top: 40px; }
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
    <div class="title">{{ \App\Models\Setting::getValue('bumk_name', 'BUMKalurahan Triharjo') }}</div>
    <div class="subtitle">{{ \App\Models\Setting::getValue('bumk_address', 'Kalurahan Triharjo, Sleman') }}</div>
    <div style="margin-top: 6px; font-weight: bold; color: #EB6081;">BUKTI TRANSAKSI KEUANGAN (FIN KERJAWAN)</div>
</div>

<table>
    <tr><td class="label">Nomor Transaksi</td><td>{{ $transaction->transaction_number }}</td></tr>
    <tr><td class="label">Tanggal</td><td>{{ FinanceFormat::date($transaction->transaction_date) }}</td></tr>
    <tr><td class="label">Jenis Transaksi</td><td>{{ strtoupper($transaction->type) }}</td></tr>
    <tr><td class="label">Sumber / Penerima</td><td>{{ $transaction->counterparty ?: '-' }}</td></tr>
    <tr><td class="label">Kategori</td><td>{{ $transaction->category?->name ?? '-' }}</td></tr>
    <tr><td class="label">Unit Usaha</td><td>{{ $transaction->unit?->name ?? 'Umum BUMKalurahan' }}</td></tr>
    <tr><td class="label">Akun Kas / Bank</td><td>{{ $transaction->account?->name }}</td></tr>
    <tr><td class="label">Metode Pembayaran</td><td>{{ strtoupper($transaction->payment_method) }}</td></tr>
    <tr><td class="label">Status</td><td>{{ strtoupper($transaction->status) }}</td></tr>
    <tr><td class="label">Keterangan</td><td>{{ $transaction->description ?: '-' }}</td></tr>
</table>

<div class="amount-box">
    Nominal: {{ FinanceFormat::idr($transaction->amount) }}
</div>

<table class="signatures">
    <tr>
        <td>Dicatat oleh,<br><br><br><strong>{{ $transaction->creator?->name }}</strong></td>
        <td>Disetujui oleh,<br><br><br><strong>{{ $transaction->approver?->name ?? '____________________' }}</strong></td>
    </tr>
</table>
</body>
</html>
