@php
    $availableContexts = collect($context['available_contexts'] ?? []);
    $activeUnitId = (int) ($context['target_unit_id'] ?? $context['target_unit']?->id ?? 0);
@endphp

@if($availableContexts->count() > 1)
    <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-1 shadow-xs">
        <span class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 flex items-center gap-1.5">
            <i data-lucide="building-2" class="w-3.5 h-3.5 text-indigo-500"></i>
            Unit Aktif
        </span>
        @foreach($availableContexts as $ctx)
            @php $isActive = (int) $ctx['unit_id'] === $activeUnitId; @endphp
            <form method="POST" action="{{ route('pimpinan.switch-unit') }}" class="inline">
                @csrf
                <input type="hidden" name="unit_id" value="{{ $ctx['unit_id'] }}">
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer {{ $isActive ? 'bg-slate-900 dark:bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span>{{ $ctx['unit_code'] ?: $ctx['unit_name'] }}</span>
                    @if($isActive)
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    @endif
                </button>
            </form>
        @endforeach
    </div>
@endif
