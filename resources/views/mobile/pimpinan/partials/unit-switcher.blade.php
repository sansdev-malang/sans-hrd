@php
    $availableContexts = collect($context['available_contexts'] ?? []);
    $activeUnitId = (int) ($context['target_unit_id'] ?? $context['target_unit']?->id ?? 0);
@endphp

@if($availableContexts->count() > 1)
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-2 shadow-xs">
        <div class="flex items-center justify-between gap-2 px-1.5 pb-1.5">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 flex items-center gap-1.5">
                <i data-lucide="building-2" class="w-3.5 h-3.5 text-emerald-500"></i>
                Pilih Unit Kerja
            </span>
            <span class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                {{ $context['target_unit']?->name ?? '-' }}
            </span>
        </div>
        <div class="grid gap-1.5" style="grid-template-columns: repeat({{ $availableContexts->count() }}, minmax(0, 1fr));">
            @foreach($availableContexts as $ctx)
                @php $isActive = (int) $ctx['unit_id'] === $activeUnitId; @endphp
                <form method="POST" action="{{ route('pimpinan.switch-unit') }}">
                    @csrf
                    <input type="hidden" name="unit_id" value="{{ $ctx['unit_id'] }}">
                    <button type="submit"
                        class="w-full py-2 px-3 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1.5 cursor-pointer {{ $isActive ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                        <span>{{ $ctx['unit_code'] ?: $ctx['unit_name'] }}</span>
                        @if($isActive)
                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        @endif
                    </button>
                </form>
            @endforeach
        </div>
    </div>
@endif
