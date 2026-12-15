@extends('layouts.app')

@section('title', 'Aset & Modal')
@section('page_title', 'Manajemen Aset & Modal BUMKalurahan')
@section('page_subtitle', 'Pencatatan inventaris aset, penyusutan, dan riwayat penyertaan modal')

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Total Nilai Perolehan Aset</div>
        <div class="mt-2 text-2xl font-bold text-[#172B4D] tabular-nums">{{ FinanceFormat::idr($totalAcquisition) }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Nilai Buku Aset Saat Ini</div>
        <div class="mt-2 text-2xl font-bold text-[#1E90FF] tabular-nums">{{ FinanceFormat::idr($totalBookValue) }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Total Modal BUMKalurahan</div>
        <div class="mt-2 text-2xl font-bold text-emerald-600 tabular-nums">{{ FinanceFormat::idr($totalCapital) }}</div>
    </div>
</div>

<!-- Daftar Aset -->
<div class="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="border-b border-slate-200 px-5 py-3.5">
        <h2 class="text-sm font-bold text-[#172B4D]">Daftar Aset BUMKalurahan</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Kode &amp; Nama Aset</th>
                    <th class="px-4 py-2.5">Unit &amp; Lokasi</th>
                    <th class="px-4 py-2.5">Tgl Beli</th>
                    <th class="px-4 py-2.5 text-right">Harga Perolehan</th>
                    <th class="px-4 py-2.5 text-right">Nilai Buku</th>
                    <th class="px-4 py-2.5">Kondisi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($assets as $a)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#172B4D]">{{ $a->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $a->code }} &bull; {{ $a->category }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div>{{ $a->unit?->name ?? 'BUMK Pusat' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $a->location ?: '-' }}</div>
                        </td>
                        <td class="px-4 py-3">{{ FinanceFormat::date($a->purchase_date) }}</td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ FinanceFormat::idr($a->acquisition_cost) }}</td>
                        <td class="px-4 py-3 text-right font-bold text-[#1E90FF] tabular-nums">{{ FinanceFormat::idr($a->book_value) }}</td>
                        <td class="px-4 py-3 uppercase">{{ str_replace('_', ' ', $a->condition) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Belum ada data aset tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($user->hasPermission('assets.manage'))
<div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="text-sm font-bold text-[#172B4D]">Catat Aset Baru</h3>
        <form method="POST" action="{{ route('assets.store-asset') }}" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="code" required placeholder="Kode Aset (AST-001)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="name" required placeholder="Nama Aset" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="category" required placeholder="Kategori (Peralatan/Kendaraan)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input type="date" name="purchase_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div x-data="rupiahInput('')">
                    <input type="text" x-model="display" @input="onInput" required placeholder="Harga Perolehan (Rp)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                    <input type="hidden" name="acquisition_cost" x-model="raw">
                </div>
                <input type="number" name="useful_life_years" value="5" min="0" max="50" required placeholder="Umur Ekonomis (Tahun)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <select name="depreciation_method" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                    <option value="straight_line">Susut Garis Lurus</option>
                    <option value="none">Tanpa Penyusutan</option>
                </select>
                <select name="condition" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                    <option value="baik">Kondisi Baik</option>
                    <option value="rusak_ringan">Rusak Ringan</option>
                    <option value="rusak_berat">Rusak Berat</option>
                </select>
                <select name="ownership_status" class="rounded-lg border border-slate-300 px-2 py-2 text-xs">
                    <option value="milik_bumk">Milik BUMK</option>
                    <option value="hibah">Hibah</option>
                    <option value="sewa">Sewa</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <select name="unit_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">BUMK Pusat</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="location" placeholder="Lokasi Aset" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#1E90FF] py-2.5 text-sm font-bold text-white hover:bg-[#1677D9]">
                + Simpan Data Aset
            </button>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h3 class="text-sm font-bold text-[#172B4D]">Catat Perubahan Modal BUMK</h3>
        <form method="POST" action="{{ route('assets.store-capital') }}" class="mt-4 space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="date" name="record_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select name="type" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="initial">Modal Awal</option>
                    <option value="addition">Penambahan Modal</option>
                    <option value="withdrawal">Penarikan Modal</option>
                </select>
            </div>
            <input type="text" name="source" required placeholder="Sumber Modal (Contoh: APBKalurahan Triharjo)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <div x-data="rupiahInput('')">
                <input type="text" x-model="display" @input="onInput" required placeholder="Nominal Modal (Rp)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold tabular-nums">
                <input type="hidden" name="amount" x-model="raw">
            </div>
            <input type="text" name="notes" placeholder="Catatan tambahan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="w-full rounded-xl bg-[#172B4D] py-2.5 text-sm font-bold text-white hover:bg-slate-800">
                + Simpan Catatan Modal
            </button>
        </form>
    </div>
</div>
@endif

<!-- Riwayat Modal -->
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="border-b border-slate-200 px-5 py-3.5">
        <h2 class="text-sm font-bold text-[#172B4D]">Riwayat Perubahan Modal</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Tanggal</th>
                    <th class="px-4 py-2.5">Jenis</th>
                    <th class="px-4 py-2.5">Sumber Modal</th>
                    <th class="px-4 py-2.5 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($capitals as $c)
                    <tr>
                        <td class="px-4 py-2.5">{{ FinanceFormat::date($c->record_date) }}</td>
                        <td class="px-4 py-2.5 uppercase font-semibold">{{ $c->type }}</td>
                        <td class="px-4 py-2.5">{{ $c->source }}</td>
                        <td class="px-4 py-2.5 text-right font-bold tabular-nums">{{ FinanceFormat::idr($c->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada catatan modal.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
