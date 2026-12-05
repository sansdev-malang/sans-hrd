<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4 sm:space-y-5 text-left">
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Riwayat Mutasi Pegawai Lintas Unit</h2>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Catatan perpindahan unit pegawai antara PAUD, SD, dan SMP beserta TMT dan nomor SK mutasi.</p>
            </div>
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Kembali ke Data Pegawai
            </a>
        </section>

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm">
            <form method="GET" action="{{ route('employees.mutations') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai, NIY, email, atau nomor SK..."
                           class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                </div>
                <select name="from_unit" class="h-9 px-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                    <option value="">Semua Unit Asal</option>
                    @foreach($schoolUnits as $unit)
                        <option value="{{ $unit->id }}" {{ (string) request('from_unit') === (string) $unit->id ? 'selected' : '' }}>Dari: {{ $unit->name }}</option>
                    @endforeach
                </select>
                <select name="to_unit" class="h-9 px-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                    <option value="">Semua Unit Tujuan</option>
                    @foreach($schoolUnits as $unit)
                        <option value="{{ $unit->id }}" {{ (string) request('to_unit') === (string) $unit->id ? 'selected' : '' }}>Ke: {{ $unit->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-9 px-4 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold rounded-lg cursor-pointer">Filter</button>
                @if(request()->hasAny(['search', 'from_unit', 'to_unit']))
                    <a href="{{ route('employees.mutations') }}" class="h-9 px-3 inline-flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg">Reset</a>
                @endif
            </form>
        </section>

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] font-bold">
                            <th class="px-4 py-3">TMT Mutasi</th>
                            <th class="px-4 py-3">Pegawai</th>
                            <th class="px-4 py-3">Perpindahan Unit</th>
                            <th class="px-4 py-3">Jabatan (Asal → Tujuan)</th>
                            <th class="px-4 py-3">No. SK & Catatan</th>
                            <th class="px-4 py-3">Diproses Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($mutations as $mut)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700 dark:text-slate-200">
                                    {{ $mut->mutation_date?->format('d M Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900 dark:text-slate-100">{{ $mut->employee_name }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $mut->employee_niy ? 'NIY: ' . $mut->employee_niy : '' }}
                                        @if($mut->employee_niy && $mut->employee_email) • @endif
                                        {{ $mut->employee_email ?? '' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold">
                                            {{ $mut->fromSchoolUnit->name ?? '-' }} (#{{ $mut->from_employee_id }})
                                        </span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-indigo-500"></i>
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 font-semibold">
                                            {{ $mut->toSchoolUnit->name ?? '-' }} (#{{ $mut->to_employee_id }})
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    <span>{{ $mut->from_position ?: '-' }}</span>
                                    <span class="mx-1 text-slate-400">→</span>
                                    <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $mut->to_position ?: '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                    @if($mut->sk_number)
                                        <div class="font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">SK: {{ $mut->sk_number }}</div>
                                    @endif
                                    @if($mut->notes)
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $mut->notes }}</div>
                                    @endif
                                    @if(!$mut->sk_number && !$mut->notes)
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-400">
                                    <div>{{ $mut->mutatedBy->name ?? 'HRD' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $mut->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="arrow-left-right" class="w-8 h-8 text-slate-300 dark:text-slate-700"></i>
                                        <p class="text-xs">Belum ada riwayat mutasi pegawai lintas unit.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($mutations->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                    {{ $mutations->links() }}
                </div>
            @endif
        </section>
    </div>
</x-admin-layout>
