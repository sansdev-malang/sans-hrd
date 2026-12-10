@php
    $catKey = strtolower(trim((string) ($ann->category ?? 'umum')));
    $catMeta = match ($catKey) {
        'penting' => [
            'label' => 'Penting',
            'icon' => 'alert-triangle',
            'iconWrap' => 'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400',
            'pill' => 'bg-rose-100/90 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300',
        ],
        'kepegawaian' => [
            'label' => 'Kepegawaian',
            'icon' => 'briefcase',
            'iconWrap' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
            'pill' => 'bg-emerald-100/80 text-[#007a38] dark:bg-emerald-950/70 dark:text-emerald-300',
        ],
        'akademik' => [
            'label' => 'Akademik',
            'icon' => 'book-open',
            'iconWrap' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400',
            'pill' => 'bg-sky-100/80 text-sky-700 dark:bg-sky-950/70 dark:text-sky-300',
        ],
        default => [
            'label' => ucfirst($catKey ?: 'Umum'),
            'icon' => 'megaphone',
            'iconWrap' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400',
            'pill' => 'bg-indigo-100/80 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300',
        ],
    };

    $rawContent = str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>', '&nbsp;'], ' ', (string) ($ann->content ?? ''));
    $plainExcerpt = trim((string) preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($rawContent), ENT_QUOTES, 'UTF-8')));
    $excerpt = \Illuminate\Support\Str::limit($plainExcerpt, 130);
    $pubDate = ($ann->publish_date ?? $ann->created_at)?->translatedFormat('d M Y, H:i');
@endphp

<div class="p-4 rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 shadow-2xs transition-all">
    <div class="flex items-start gap-3">
        <a href="{{ route('announcements.show', $ann) }}" class="w-9 h-9 rounded-xl {{ $catMeta['iconWrap'] }} flex items-center justify-center shrink-0 mt-0.5 active:scale-95 transition-transform">
            <i data-lucide="{{ $catMeta['icon'] }}" class="w-4 h-4"></i>
        </a>

        <a href="{{ route('announcements.show', $ann) }}" class="min-w-0 flex-1 active:opacity-85 transition-opacity">
            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wide {{ $catMeta['pill'] }}">
                    {{ $catMeta['label'] }}
                </span>
                @if(!$ann->is_active)
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-slate-200/80 text-slate-600 dark:bg-zinc-800 dark:text-zinc-400">Draft</span>
                @endif
                @if(!empty($ann->attachment))
                    <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-slate-400 dark:text-zinc-500">
                        <i data-lucide="paperclip" class="w-3 h-3"></i>
                        <span>Lampiran</span>
                    </span>
                @endif
            </div>

            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug line-clamp-1">
                {{ $ann->title }}
            </h3>

            @if($excerpt !== '')
                <p class="text-[11px] text-slate-500 dark:text-zinc-400 leading-relaxed line-clamp-2 mt-0.5">
                    {{ $excerpt }}
                </p>
            @endif

            <div class="flex items-center gap-2 mt-1.5 text-[10px] font-medium text-slate-400 dark:text-zinc-500">
                <span class="inline-flex items-center gap-1">
                    <i data-lucide="clock" class="w-3 h-3"></i>
                    {{ $pubDate }}
                </span>
                @if(!empty($ann->creator?->name))
                    <span>&bull;</span>
                    <span class="truncate">{{ $ann->creator->name }}</span>
                @endif
            </div>
        </a>

        <a href="{{ route('announcements.edit', $ann) }}" class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 flex items-center justify-center shrink-0 active:scale-95 transition-transform" aria-label="Edit pengumuman">
            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
        </a>
    </div>
</div>
