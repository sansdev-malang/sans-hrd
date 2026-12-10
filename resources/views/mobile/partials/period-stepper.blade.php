@php
    $prevUrl = $prevUrl ?? '#';
    $nextUrl = $nextUrl ?? null;
    $disableNext = $disableNext ?? empty($nextUrl);
    $label = $label ?? '';
    $subtitle = $subtitle ?? null;
    $containerClass = $containerClass ?? 'bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 shadow-sm';
@endphp

<div data-ajax-links class="{{ $containerClass }} flex items-center justify-between gap-2">
    <a href="{{ $prevUrl }}"
       class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
       aria-label="Periode Sebelumnya">
        <i data-lucide="chevron-left" class="w-4 h-4"></i>
    </a>

    <div class="flex-1 min-w-0 text-center px-2 select-none">
        <div class="text-xs font-extrabold text-slate-900 dark:text-white leading-tight truncate">{{ $label }}</div>
        @if(!empty($subtitle))
            <div class="text-[10.5px] font-medium text-slate-500 dark:text-zinc-400 mt-0.5 truncate">{{ $subtitle }}</div>
        @endif
    </div>

    @if(!$disableNext && $nextUrl)
        <a href="{{ $nextUrl }}"
           class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
           aria-label="Periode Berikutnya">
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </a>
    @else
        <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-zinc-800/40 flex items-center justify-center text-slate-300 dark:text-zinc-600 cursor-not-allowed shrink-0"
              aria-hidden="true">
            <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </span>
    @endif
</div>
