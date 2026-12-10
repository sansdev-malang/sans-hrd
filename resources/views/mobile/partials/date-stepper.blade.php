@php
    $action = $action ?? url()->current();
    $name = $name ?? 'date';
    $value = $value ?? date('Y-m-d');
    $hiddenParams = array_filter($hiddenParams ?? [], fn ($v) => $v !== null && $v !== '');
    $maxDate = $maxDate ?? null;
    $variant = $variant ?? 'card';

    \Carbon\Carbon::setLocale('id');
    $cDate = \Carbon\Carbon::parse($value);
    $prevDateVal = $cDate->copy()->subDay()->format('Y-m-d');
    $nextDateVal = $cDate->copy()->addDay()->format('Y-m-d');
    $disableNext = $maxDate ? ($value >= $maxDate) : false;

    $sep = str_contains($action, '?') ? '&' : '?';
    $prevUrl = $action . $sep . http_build_query(array_merge($hiddenParams, [$name => $prevDateVal]));
    $nextUrl = $action . $sep . http_build_query(array_merge($hiddenParams, [$name => $nextDateVal]));
    $formattedLabel = $variant === 'hero'
        ? $cDate->translatedFormat('d M Y')
        : $cDate->translatedFormat('D, d M Y');
@endphp

@if($variant === 'hero')
    <form data-ajax-links method="GET" action="{{ $action }}" class="inline-flex items-center gap-1 rounded-2xl bg-white/15 border border-white/25 p-1 backdrop-blur-xs shrink-0">
        @foreach($hiddenParams as $hk => $hv)
            <input type="hidden" name="{{ $hk }}" value="{{ $hv }}">
        @endforeach
        <a href="{{ $prevUrl }}"
           class="w-7 h-7 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center text-white active:scale-95 transition shrink-0"
           aria-label="Hari Sebelumnya">
            <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
        </a>
        <label class="relative px-2 h-7 flex items-center gap-1.5 text-white text-[11px] font-extrabold cursor-pointer select-none">
            <i data-lucide="calendar" class="w-3.5 h-3.5 text-emerald-100 shrink-0"></i>
            <span class="whitespace-nowrap">{{ $formattedLabel }}</span>
            <input type="date" name="{{ $name }}" value="{{ $value }}" @if($maxDate) max="{{ $maxDate }}" @endif
                   onchange="this.form.submit()"
                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
        </label>
        @if(!$disableNext)
            <a href="{{ $nextUrl }}"
               class="w-7 h-7 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center text-white active:scale-95 transition shrink-0"
               aria-label="Hari Berikutnya">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </a>
        @else
            <span class="w-7 h-7 rounded-xl bg-white/5 flex items-center justify-center text-white/40 cursor-not-allowed shrink-0" aria-hidden="true">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </span>
        @endif
    </form>
@else
    <form data-ajax-links method="GET" action="{{ $action }}"
          class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 shadow-sm flex items-center justify-between gap-2">
        @foreach($hiddenParams as $hk => $hv)
            <input type="hidden" name="{{ $hk }}" value="{{ $hv }}">
        @endforeach
        <a href="{{ $prevUrl }}"
           class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
           aria-label="Hari Sebelumnya">
            <i data-lucide="chevron-left" class="w-4 h-4"></i>
        </a>

        <label class="relative flex-1 min-w-0 h-10 px-2 flex items-center justify-center gap-1.5 cursor-pointer select-none">
            <i data-lucide="calendar" class="w-3.5 h-3.5 text-[#009846] dark:text-emerald-400 shrink-0"></i>
            <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $formattedLabel }}</span>
            <input type="date" name="{{ $name }}" value="{{ $value }}" @if($maxDate) max="{{ $maxDate }}" @endif
                   onchange="this.form.submit()"
                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
        </label>

        @if(!$disableNext)
            <a href="{{ $nextUrl }}"
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
               aria-label="Hari Berikutnya">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        @else
            <span class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-zinc-800/40 flex items-center justify-center text-slate-300 dark:text-zinc-600 cursor-not-allowed shrink-0" aria-hidden="true">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </span>
        @endif
    </form>
@endif
