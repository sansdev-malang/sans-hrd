@php
    $catKey = strtolower(trim((string) ($announcement->category ?? 'umum')));
    $catMeta = match ($catKey) {
        'penting' => [
            'label' => 'Penting',
            'bar' => 'bg-rose-500',
            'pill' => 'bg-rose-100/90 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300',
        ],
        'kepegawaian' => [
            'label' => 'Kepegawaian',
            'bar' => 'bg-[#009846]',
            'pill' => 'bg-emerald-100/80 text-[#007a38] dark:bg-emerald-950/70 dark:text-emerald-300',
        ],
        'akademik' => [
            'label' => 'Akademik',
            'bar' => 'bg-sky-500',
            'pill' => 'bg-sky-100/80 text-sky-700 dark:bg-sky-950/70 dark:text-sky-300',
        ],
        default => [
            'label' => ucfirst($catKey ?: 'Umum'),
            'bar' => 'bg-indigo-500',
            'pill' => 'bg-indigo-100/80 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300',
        ],
    };
    $canManageAnnouncements = auth()->check() && !auth()->user()->isLeadership();
    $pubDate = ($announcement->publish_date ?? $announcement->created_at)?->translatedFormat('d M Y, H:i');
@endphp

<x-mobile-layout :title="'Detail Pengumuman'" :subtitle="$catMeta['label']" :backUrl="route('announcements.index')">
    <div class="p-4 space-y-4">
        <article class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs">
            <div class="h-1.5 w-full {{ $catMeta['bar'] }}"></div>

            <div class="p-5 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide {{ $catMeta['pill'] }}">
                        {{ $catMeta['label'] }}
                    </span>
                    @if($canManageAnnouncements)
                    <div class="flex items-center gap-1.5">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $announcement->is_active ? 'bg-emerald-50 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                            {{ $announcement->is_active ? 'Aktif' : 'Draft' }}
                        </span>
                        <a href="{{ route('announcements.edit', $announcement) }}"
                           class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 flex items-center justify-center active:scale-95 transition-transform"
                           aria-label="Edit pengumuman">
                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                    @endif
                </div>

                <h1 class="text-base font-extrabold text-slate-900 dark:text-white leading-snug">
                    {{ $announcement->title }}
                </h1>

                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-zinc-400 py-2.5 border-y border-slate-100 dark:border-zinc-800">
                    <span>Oleh <strong class="text-slate-700 dark:text-zinc-200">{{ $announcement->creator->name ?? 'Admin' }}</strong></span>
                    <span class="inline-flex items-center gap-1 font-mono text-[10px]">
                        <i data-lucide="clock" class="w-3 h-3"></i>
                        {{ $pubDate }} WIB
                    </span>
                </div>

                <div class="prose prose-sm prose-slate dark:prose-invert max-w-none text-xs text-slate-700 dark:text-zinc-200 leading-relaxed">
                    {!! $announcement->content !!}
                </div>

                @if($announcement->attachment)
                    @php
                        $ext = strtolower(pathinfo((string) $announcement->attachment, PATHINFO_EXTENSION));
                        $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);
                        $attachmentUrl = filter_var($announcement->attachment, FILTER_VALIDATE_URL)
                            ? $announcement->attachment
                            : \Illuminate\Support\Facades\Storage::url($announcement->attachment);
                    @endphp
                    <div class="pt-3 border-t border-slate-100 dark:border-zinc-800 space-y-3">
                        @if($isImage)
                            <img src="{{ $attachmentUrl }}" alt="Lampiran Pengumuman" class="w-full rounded-2xl border border-slate-200 dark:border-zinc-800 object-contain max-h-64 bg-slate-50 dark:bg-zinc-950">
                        @endif
                        <a href="{{ $attachmentUrl }}" download="{{ basename($announcement->attachment) }}"
                           class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 active:scale-[0.99] transition-transform">
                            <i data-lucide="download" class="w-4 h-4"></i>
                            <span>Unduh Lampiran ({{ strtoupper($ext) }})</span>
                        </a>
                    </div>
                @endif
            </div>
        </article>

        @if($canManageAnnouncements && isset($units) && count($units) > 0)
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 shadow-2xs">
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Unit Penerima</h3>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($units as $u)
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-zinc-800 text-[11px] font-bold text-slate-700 dark:text-zinc-200">
                            {{ $u->name ?? $u['name'] ?? '-' }}
                        </span>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-mobile-layout>
