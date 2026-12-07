<x-admin-layout>
    <div class="p-4 sm:p-6 max-w-4xl mx-auto space-y-5 text-left">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-lg font-bold text-slate-900 dark:text-slate-50">Edit Data Pegawai</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $employee['name'] ?? '-' }} &bull; {{ $unit->name }}</p>
            </div>
            <a href="{{ route('employees.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Kembali
            </a>
        </div>

        @include('employees.partials.edit-form', ['isMobile' => false])
    </div>
</x-admin-layout>
