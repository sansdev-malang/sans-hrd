<x-mobile-layout :title="'Log Sistem'" :subtitle="$selectedFileName ?? 'laravel.log'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{ showClear: false }">
        @php
            $errorCount = ($levelStats['error'] ?? 0) + ($levelStats['critical'] ?? 0) + ($levelStats['emergency'] ?? 0) + ($levelStats['alert'] ?? 0);
            $infoCount = ($levelStats['info'] ?? 0) + ($levelStats['debug'] ?? 0) + ($levelStats['notice'] ?? 0);
        @endphp

        <!-- STATS STRIP -->
        <div data-ajax-sync="stats" class="grid grid-cols-3 gap-2 text-center">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Total</p>
                <p class="text-base font-extrabold font-mono text-slate-900 dark:text-white">{{ number_format($levelStats['total'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3">
                <p class="text-[10px] font-bold text-rose-500 dark:text-rose-400 uppercase">Error</p>
                <p class="text-base font-extrabold font-mono text-rose-600 dark:text-rose-400">{{ number_format($errorCount, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3">
                <p class="text-[10px] font-bold text-amber-500 dark:text-amber-400 uppercase">Warning</p>
                <p class="text-base font-extrabold font-mono text-amber-600 dark:text-amber-400">{{ number_format($levelStats['warning'] ?? 0, 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- FILE + ACTIONS -->
        <div class="flex items-center gap-2">
            @if(count($files ?? []) > 1)
                <form method="GET" action="{{ route('system-logs.index') }}" class="flex-1">
                    <select name="file" onchange="this.form.submit()" class="w-full h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-mono">
                        @foreach($files as $f)
                            <option value="{{ $f['name'] }}" {{ $selectedFileName === $f['name'] ? 'selected' : '' }}>{{ $f['name'] }} ({{ $f['size'] }})</option>
                        @endforeach
                    </select>
                </form>
            @else
                <div class="flex-1 h-10 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-mono flex items-center text-slate-600 truncate">
                    {{ $selectedFileName }} ({{ $selectedFile['size'] ?? '0 B' }})
                </div>
            @endif

            @if($selectedFile && ($selectedFile['raw_size'] ?? 0) > 0)
                <a href="{{ route('system-logs.download', ['file' => $selectedFileName]) }}" data-no-loader
                   class="h-10 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold flex items-center">
                    <i data-lucide="download" class="w-4 h-4"></i>
                </a>
                <button type="button" @click="showClear = true"
                        class="h-10 px-3 rounded-xl bg-rose-600 text-white text-xs font-extrabold flex items-center gap-1">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            @endif
        </div>

        <!-- LEVEL PILLS -->
        <div data-ajax-links data-ajax-sync="level-pills" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
            @foreach(['all' => 'Semua', 'error_critical' => 'Error', 'warning' => 'Warning', 'info' => 'Info', 'debug' => 'Debug'] as $lvlKey => $lvlLabel)
                <a href="{{ route('system-logs.index', array_merge(request()->except('level', 'page'), ['level' => $lvlKey])) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ ($filterLevel ?? 'all') === $lvlKey ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $lvlLabel }}
                </a>
            @endforeach
        </div>

        <!-- LOG ENTRIES -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($paginatedEntries as $entry)
                @php
                    $lvl = strtoupper($entry['level'] ?? 'INFO');
                    $isErr = in_array($lvl, ['ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT']);
                    $badge = $isErr ? 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400' : ($lvl === 'WARNING' ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400' : 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400');
                @endphp
                <div x-data="{ open: false }" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $badge }}">{{ $lvl }}</span>
                        <span class="text-[10px] font-mono text-slate-400">{{ $entry['timestamp'] ?? '' }}</span>
                    </div>
                    <p class="text-xs font-mono text-slate-800 dark:text-zinc-200 break-words leading-relaxed">
                        {{ $entry['message'] ?? $entry['raw'] ?? '' }}
                    </p>
                    @if(!empty($entry['stack_trace']))
                        <button type="button" @click="open = !open" class="text-[11px] font-extrabold text-[#009846] dark:text-emerald-400">
                            <span x-text="open ? 'Sembunyikan Trace' : 'Lihat Stack Trace'"></span>
                        </button>
                        <pre x-show="open" x-cloak class="p-2.5 rounded-xl bg-slate-950 text-slate-200 text-[10px] font-mono overflow-x-auto max-h-56">{{ $entry['stack_trace'] }}</pre>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada entri log.
                </div>
            @endforelse
        </div>

        @if(method_exists($paginatedEntries, 'hasPages') && $paginatedEntries->hasPages())
            <div>{{ $paginatedEntries->appends(request()->query())->links() }}</div>
        @endif
        </div>

        <!-- CLEAR MODAL -->
        <template x-teleport="body">
            <div x-show="showClear" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showClear = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-4 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Kosongkan Log?</h3>
                    <p class="text-xs text-slate-500">Semua catatan di <span class="font-mono font-bold">{{ $selectedFileName }}</span> akan dihapus permanen.</p>
                    <form action="{{ route('system-logs.clear', ['file' => $selectedFileName]) }}" method="POST" class="flex gap-2">
                        @csrf
                        <button type="button" @click="showClear = false" class="flex-1 h-11 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-extrabold">Batal</button>
                        <button type="submit" class="flex-1 h-11 rounded-2xl bg-rose-600 text-white text-xs font-extrabold">Ya, Kosongkan</button>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
