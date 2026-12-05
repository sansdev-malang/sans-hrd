<x-mobile-layout :title="'Detail Pengumuman'" :subtitle="ucfirst($announcement->category ?? 'Umum')" :backUrl="route('announcements.index')">
    <div class="p-4 space-y-4">
        <article class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-5 shadow-2xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $announcement->category === 'penting' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-[#009846]' }}">
                    {{ $announcement->category ?? 'Umum' }}
                </span>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase {{ $announcement->is_active ? 'bg-emerald-50 text-[#009846]' : 'bg-slate-100 text-slate-500' }}">
                    {{ $announcement->is_active ? 'Aktif' : 'Draft' }}
                </span>
            </div>

            <h1 class="text-lg font-extrabold text-slate-900 dark:text-white leading-snug">
                {{ $announcement->title }}
            </h1>

            <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-zinc-400 border-y border-slate-100 dark:border-zinc-800 py-3">
                <span>Oleh: <strong class="text-slate-700 dark:text-zinc-200">{{ $announcement->creator->name ?? 'Admin' }}</strong></span>
                <span class="font-mono">{{ $announcement->publish_date ? $announcement->publish_date->format('d M Y, H:i') : $announcement->created_at->format('d M Y') }}</span>
            </div>

            <div class="prose prose-sm prose-slate dark:prose-invert max-w-none text-slate-700 dark:text-zinc-200 leading-relaxed">
                {!! $announcement->content !!}
            </div>

            @if($announcement->attachment)
                @php
                    $ext = strtolower(pathinfo($announcement->attachment, PATHINFO_EXTENSION));
                    $isImage = in_array($ext, ['png', 'jpg', 'jpeg', 'webp']);
                    $attachmentUrl = filter_var($announcement->attachment, FILTER_VALIDATE_URL)
                        ? $announcement->attachment
                        : \Illuminate\Support\Facades\Storage::url($announcement->attachment);
                @endphp
                <div class="pt-3 border-t border-slate-100 dark:border-zinc-800 space-y-3">
                    @if($isImage)
                        <img src="{{ $attachmentUrl }}" alt="Lampiran" class="w-full rounded-2xl border border-slate-200 dark:border-zinc-800 object-contain max-h-64">
                    @endif
                    <a href="{{ $attachmentUrl }}" download="{{ basename($announcement->attachment) }}"
                       class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Unduh Lampiran ({{ strtoupper($ext) }})</span>
                    </a>
                </div>
            @endif
        </article>

        @if(isset($units) && count($units) > 0)
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5">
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

        <a href="{{ route('announcements.edit', $announcement) }}"
           class="w-full h-11 rounded-2xl bg-slate-900 dark:bg-zinc-800 text-white text-xs font-extrabold flex items-center justify-center gap-2">
            <i data-lucide="edit-3" class="w-4 h-4"></i>
            <span>Edit Pengumuman</span>
        </a>
    </div>
</x-mobile-layout>
