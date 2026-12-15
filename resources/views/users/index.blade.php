@extends('layouts.app')

@section('title', 'Pengguna & Hak Akses')
@section('page_title', 'Manajemen Pengguna & Hak Akses')
@section('page_subtitle', 'Kelola akun pengelola BUMKalurahan dan kewenangan masing-masing role')

@section('content')
<div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <!-- Daftar Pengguna -->
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs lg:col-span-2">
        <div class="border-b border-slate-200 px-5 py-3.5">
            <h2 class="text-sm font-bold text-[#172B4D]">Daftar Pengguna</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-2.5">Nama &amp; Email</th>
                        <th class="px-4 py-2.5">Role</th>
                        <th class="px-4 py-2.5">Unit</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#172B4D]">{{ $u->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $u->role?->name }}</td>
                            <td class="px-4 py-3">{{ $u->unit?->name ?? 'Semua Unit' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tambah Pengguna Baru -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <h2 class="text-sm font-bold text-[#172B4D]">Tambah Pengguna Baru</h2>
        <form method="POST" action="{{ route('users.store') }}" class="mt-4 space-y-3 text-xs">
            @csrf
            <input type="text" name="name" required placeholder="Nama Lengkap" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="email" name="email" required placeholder="Email Login" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="password" name="password" required minlength="8" placeholder="Kata Sandi (min. 8 karakter)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="role_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($roles as $r)
                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                @endforeach
            </select>
            <select name="unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua Unit (Khusus bukan Pengelola Unit)</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                @endforeach
            </select>
            <input type="text" name="position" placeholder="Jabatan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="w-full rounded-xl bg-[#1E90FF] py-2.5 text-sm font-bold text-white hover:bg-[#1677D9]">
                + Simpan Pengguna
            </button>
        </form>
    </div>
</div>

<!-- Pengaturan Hak Akses Role -->
<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
    <h2 class="text-sm font-bold text-[#172B4D]">Pengaturan Hak Akses per Role</h2>
    <p class="mt-0.5 text-xs text-slate-500">Direktur memiliki akses penuh. Role lain dapat disesuaikan sesuai kebutuhan BUMKalurahan.</p>

    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
        @foreach($roles->where('slug', '!=', 'direktur') as $role)
            <form method="POST" action="{{ route('users.roles.permissions', $role) }}" class="rounded-xl border border-slate-200 p-4 text-xs">
                @csrf
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm font-bold text-[#172B4D]">{{ $role->name }}</div>
                        <div class="text-[11px] text-slate-500">{{ $role->description }}</div>
                    </div>
                    <button type="submit" class="rounded-lg bg-[#172B4D] px-3 py-1.5 font-semibold text-white hover:bg-slate-800">Simpan</button>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-1.5">
                    @php $rolePermIds = $role->permissions->pluck('id')->all(); @endphp
                    @foreach($permissions as $perm)
                        <label class="flex items-center gap-1.5 text-[11px] text-slate-700">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" @checked(in_array($perm->id, $rolePermIds)) class="rounded border-slate-300 text-[#1E90FF]">
                            <span>{{ $perm->name }}</span>
                        </label>
                    @endforeach
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
