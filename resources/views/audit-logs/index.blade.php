@extends('layouts.app')

@section('title', 'Audit Log')
@section('page_title', 'Audit Log & Riwayat Aktivitas')
@section('page_subtitle', 'Catatan transparan seluruh aktivitas pengguna dan perubahan data keuangan')

@section('content')
@php use App\Support\FinanceFormat; @endphp

<form method="GET" action="{{ route('audit-logs.index') }}" class="mb-5 flex flex-wrap gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-xs">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari aktivitas atau alasan..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2">
    <select name="action" class="rounded-lg border border-slate-300 px-3 py-2">
        <option value="">Semua Aktivitas</option>
        @foreach($actions as $act)
            <option value="{{ $act }}" @selected(request('action') === $act)>{{ $act }}</option>
        @endforeach
    </select>
    <button type="submit" class="rounded-lg bg-[#172B4D] px-4 py-2 font-semibold text-white">Filter</button>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Pengguna</th>
                    <th class="px-4 py-3">Aktivitas</th>
                    <th class="px-4 py-3">Alasan / Catatan</th>
                    <th class="px-4 py-3">Perubahan Data</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 whitespace-nowrap text-slate-500">{{ FinanceFormat::dateTime($log->created_at) }}</td>
                        <td class="px-4 py-2.5 font-semibold text-[#172B4D]">{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="px-4 py-2.5"><span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-[11px]">{{ $log->action }}</span></td>
                        <td class="px-4 py-2.5">{{ $log->reason ?: '-' }}</td>
                        <td class="px-4 py-2.5 max-w-md text-[11px] text-slate-500">
                            @if($log->old_values)
                                <div><strong>Sebelum:</strong> {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</div>
                            @endif
                            @if($log->new_values)
                                <div><strong>Sesudah:</strong> {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada catatan audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-4 py-3">{{ $logs->links() }}</div>
</div>
@endsection
