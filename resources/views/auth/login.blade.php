<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Fin Kerjawan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F7F9FC] p-4">
<div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 flex justify-center">
            <img src="{{ asset('images/logo-kerjawan.png') }}" alt="Logo Kerjawan" class="h-12 w-auto object-contain">
        </div>
        <h1 class="text-2xl font-bold text-[#172B4D]">Fin Kerjawan</h1>
        <p class="mt-1 text-sm text-slate-500">Financial Management System — BUMKalurahan Triharjo</p>
        <p class="mt-2 text-xs font-semibold text-[#1E90FF]">Kelola Keuangan, Pantau Keuntungan, Bangun Transparansi.</p>
    </div>

    @if(session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-[#172B4D]">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   placeholder="contoh: direktur@finkerjawan.id"
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none focus:ring-2 focus:ring-[#1E90FF]/20">
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-[#172B4D]">Kata Sandi</label>
            <input id="password" type="password" name="password" required
                   placeholder="Masukkan kata sandi"
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none focus:ring-2 focus:ring-[#1E90FF]/20">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#1E90FF] focus:ring-[#1E90FF]">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-gradient-to-r from-[#1E90FF] to-[#EB6081] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-95">
            Masuk ke Dashboard
        </button>
    </form>

    <div class="mt-6 rounded-xl bg-slate-50 p-3.5 text-xs text-slate-600">
        <div class="font-semibold text-[#172B4D]">Akun Demo Awal (Kata sandi: <code class="font-mono">password</code>):</div>
        <ul class="mt-1.5 space-y-1">
            <li>Direktur: <span class="font-mono">direktur@finkerjawan.id</span></li>
            <li>Bendahara: <span class="font-mono">bendahara@finkerjawan.id</span></li>
            <li>Admin: <span class="font-mono">admin@finkerjawan.id</span></li>
            <li>Pengelola Unit: <span class="font-mono">unit1@finkerjawan.id</span></li>
            <li>Pengawas: <span class="font-mono">pengawas@finkerjawan.id</span></li>
        </ul>
    </div>
</div>
</body>
</html>
