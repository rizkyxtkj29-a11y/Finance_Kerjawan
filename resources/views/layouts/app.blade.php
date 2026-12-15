<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Fin Kerjawan') — {{ \App\Models\Setting::getValue('bumk_name', 'BUMKalurahan Triharjo') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F9FC] text-[#172B4D] antialiased" x-data="{ sidebarOpen: false }">
@php
    $authUser = auth()->user();
    $bumkName = \App\Models\Setting::getValue('bumk_name', 'BUMKalurahan Triharjo');
    $includeDemo = \App\Models\Setting::getValue('include_demo_data', '1') === '1';
    $pendingApprovalCount = \App\Models\Transaction::where('status', 'pending')
        ->when(!$includeDemo, fn($q) => $q->where('is_demo', false))
        ->count();
@endphp

<div class="flex min-h-screen">
    <!-- Mobile backdrop -->
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" style="display: none;"></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="no-print fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-[#172B4D] text-white transition-transform duration-200 lg:static lg:translate-x-0">
        <div class="flex h-16 items-center justify-between border-b border-white/10 px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <div class="flex h-10 items-center justify-center rounded-lg bg-white px-2 py-1 shadow-sm">
                    <img src="{{ asset('images/logo-kerjawan.png') }}" alt="Logo Kerjawan" class="h-6 w-auto object-contain">
                </div>
                <div>
                    <div class="text-sm font-bold tracking-tight text-white">Fin Kerjawan</div>
                    <div class="text-[10px] text-slate-300 truncate max-w-[110px]">{{ $bumkName }}</div>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="rounded p-1 text-slate-300 hover:bg-white/10 lg:hidden">
                <span class="sr-only">Tutup menu</span>
                &times;
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            @php
                $navItems = [
                    ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'perm' => 'dashboard.view'],
                    ['route' => 'transactions.index', 'match' => 'transactions.*', 'label' => 'Transaksi', 'perm' => 'transactions.view'],
                    ['route' => 'units.index', 'match' => 'units.*', 'label' => 'Unit Usaha', 'perm' => 'units.view'],
                    ['route' => 'accounts.index', 'match' => 'accounts.*', 'label' => 'Kas & Bank', 'perm' => 'accounts.view'],
                    ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Laporan Keuangan', 'perm' => 'reports.view'],
                    ['route' => 'assets.index', 'match' => 'assets.*', 'label' => 'Aset & Modal', 'perm' => 'assets.view'],
                    ['route' => 'approvals.index', 'match' => 'approvals.*', 'label' => 'Persetujuan', 'perm' => 'transactions.approve', 'badge' => $pendingApprovalCount],
                    ['route' => 'audit-logs.index', 'match' => 'audit-logs.*', 'label' => 'Audit Log', 'perm' => 'audit.view'],
                    ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Pengguna & Akses', 'perm' => 'users.manage'],
                    ['route' => 'settings.index', 'match' => 'settings.*', 'label' => 'Pengaturan', 'perm' => 'settings.manage'],
                ];
            @endphp

            @foreach($navItems as $item)
                @if($authUser && $authUser->hasPermission($item['perm']))
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center justify-between rounded-lg px-3.5 py-2.5 font-medium transition {{ $active ? 'bg-gradient-to-r from-[#1E90FF] to-[#EB6081] text-white shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span>{{ $item['label'] }}</span>
                        @if(!empty($item['badge']) && $item['badge'] > 0)
                            <span class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-slate-900">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-white/10 p-4 text-xs text-slate-400">
            <p class="font-medium text-slate-200">Kelola Keuangan, Pantau Keuntungan, Bangun Transparansi.</p>
            <p class="mt-1">WIB (Asia/Jakarta)</p>
        </div>
    </aside>

    <!-- Main Area -->
    <div class="flex min-w-0 flex-1 flex-col">
        <!-- Header -->
        <header class="no-print sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true"
                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 lg:hidden">
                    Menu
                </button>
                <div>
                    <h1 class="text-base font-bold text-[#172B4D] sm:text-lg">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p class="hidden text-xs text-slate-500 sm:block">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                @if($includeDemo)
                    <span class="hidden rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 sm:inline-flex">
                        Data Simulasi Aktif
                    </span>
                @endif

                @if($authUser && $authUser->hasPermission('transactions.approve') && $pendingApprovalCount > 0)
                    <a href="{{ route('approvals.index') }}"
                       class="relative rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">
                        Menunggu Persetujuan ({{ $pendingApprovalCount }})
                    </a>
                @endif

                <div class="hidden text-right sm:block">
                    <div class="text-sm font-semibold text-[#172B4D]">{{ $authUser?->name }}</div>
                    <div class="text-xs text-slate-500">{{ $authUser?->role?->name }}</div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <!-- Flash Messages -->
        <main class="flex-1 p-4 sm:p-6">
            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <div class="font-semibold">Mohon periksa kembali isian Anda:</div>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
