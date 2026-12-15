@extends('layouts.app')

@section('title', 'Unit Usaha')
@section('page_title', 'Manajemen Unit Usaha')
@section('page_subtitle', 'Pantau kinerja, keuntungan, dan kontribusi masing-masing unit usaha (' . $period['label'] . ')')

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<!-- Highlights -->
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5">
        <div class="text-xs font-bold uppercase tracking-wide text-emerald-700">Unit Usaha Paling Menguntungkan</div>
        @if($mostProfitable)
            <div class="mt-2 text-lg font-bold text-[#172B4D]">{{ $mostProfitable['unit']->name }}</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600 tabular-nums">{{ FinanceFormat::idr($mostProfitable['net_profit']) }}</div>
            <div class="mt-1 text-xs text-slate-600">Kontribusi pendapatan: {{ $mostProfitable['contribution_percent'] }}%</div>
        @else
            <div class="mt-2 text-sm text-slate-500">Belum ada data unit usaha.</div>
        @endif
    </div>

    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5">
        <div class="text-xs font-bold uppercase tracking-wide text-rose-700">Unit Usaha Mengalami Kerugian</div>
        @if($lossUnits->isNotEmpty())
            <ul class="mt-2 space-y-1 text-sm">
                @foreach($lossUnits as $lu)
                    <li class="flex items-center justify-between">
                        <a href="{{ route('units.show', $lu['unit']) }}" class="font-semibold text-[#172B4D] hover:underline">{{ $lu['unit']->name }}</a>
                        <span class="font-bold text-rose-600 tabular-nums">{{ FinanceFormat::idr($lu['net_profit']) }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="mt-2 text-sm font-medium text-emerald-700">Tidak ada unit usaha yang merugi pada periode ini.</div>
        @endif
    </div>
</div>

<!-- Unit Cards Grid -->
<div class="mb-8 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
    @foreach($performance as $row)
        @php $u = $row['unit']; @endphp
        <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-mono font-semibold text-slate-400">{{ $u->code }}</span>
                        <h3 class="text-base font-bold text-[#172B4D]">{{ $u->name }}</h3>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                        {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500">{{ $u->description ?: 'Belum ada deskripsi.' }}</p>
                <div class="mt-2 text-xs text-slate-600">Penanggung jawab: <strong>{{ $u->manager_name ?: '-' }}</strong></div>

                <div class="mt-4 space-y-2 border-t border-slate-100 pt-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Modal Awal</span>
                        <span class="font-semibold tabular-nums">{{ FinanceFormat::idr($u->initial_capital) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pemasukan</span>
                        <span class="font-semibold text-emerald-600 tabular-nums">{{ FinanceFormat::idr($row['income']) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Pengeluaran</span>
                        <span class="font-semibold text-rose-600 tabular-nums">{{ FinanceFormat::idr($row['expense']) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2">
                        <span class="font-bold text-[#172B4D]">Laba / Rugi</span>
                        <span class="font-bold tabular-nums {{ $row['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ FinanceFormat::idr($row['net_profit']) }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kontribusi ke BUMK</span>
                        <span class="font-semibold text-[#1E90FF]">{{ $row['contribution_percent'] }}%</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100">
                <a href="{{ route('units.show', $u) }}"
                   class="block w-full rounded-lg bg-[#172B4D] py-2 text-center text-xs font-semibold text-white hover:bg-slate-800">
                    Lihat Detail &amp; Kelola Unit
                </a>
            </div>
        </div>
    @endforeach
</div>

<!-- Add New Unit (Direktur / units.manage) -->
@if($user->hasPermission('units.manage'))
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-sm font-bold text-[#172B4D]">Tambah Unit Usaha Baru</h2>
        <p class="mt-0.5 text-xs text-slate-500">Nama unit usaha fleksibel dan dapat diubah kapan saja sesuai perkembangan BUMKalurahan.</p>

        <form method="POST" action="{{ route('units.store') }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Kode Unit *</label>
                <input type="text" name="code" required placeholder="Contoh: UNIT-04" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Unit Usaha *</label>
                <input type="text" name="name" required placeholder="Contoh: Unit Pengelolaan Sampah" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Penanggung Jawab</label>
                <input type="text" name="manager_name" placeholder="Nama pengelola" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal Mulai Operasional</label>
                <input type="date" name="started_at" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-data="rupiahInput('0')">
                <label class="mb-1 block text-xs font-semibold text-slate-600">Modal Awal (Rp)</label>
                <input type="text" x-model="display" @input="onInput" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                <input type="hidden" name="initial_capital" x-model="raw">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Deskripsi Singkat</label>
                <input type="text" name="description" placeholder="Bidang usaha unit ini" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
                <button type="submit" class="rounded-xl bg-[#1E90FF] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#1677D9]">
                    + Simpan Unit Usaha
                </button>
            </div>
        </form>
    </div>
@endif
@endsection
