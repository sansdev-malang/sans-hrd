<x-mobile-layout :title="'Pengumuman'" :subtitle="'Informasi Terpusat'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5">
        <div class="flex items-center justify-between gap-2">
            <form action="{{ route('announcements.sync') }}" method="POST">
                @csrf
                <button type="submit" class="h-10 px-4 rounded-2xl bg-[#009846]/12 text-[#009846] text-xs font-extrabold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sync Unit
                </button>
            </form>
            <a href="{{ route('announcements.create') }}" class="h-10 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-sm">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Baru
            </a>
        </div>

        <div class="space-y-2.5">
            @forelse($announcements as $ann)
                <a href="{{ route('announcements.show', $ann) }}"
                   class="block bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs active:scale-[0.98] transition-transform space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                            {{ $ann->category }}
                        </span>
                        <span class="text-[10px] text-slate-400 font-mono">
                            {{ $ann->publish_date ? $ann->publish_date->format('d M Y') : $ann->created_at->format('d M Y') }}
                        </span>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug">{{ $ann->title }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400">Oleh {{ $ann->creator->name ?? 'Admin' }}</p>
                </a>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada pengumuman.</div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="flex items-center justify-between pt-1">
                <a href="{{ $announcements->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $announcements->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                <span class="text-[11px] font-bold text-slate-500">{{ $announcements->currentPage() }} / {{ $announcements->lastPage() }}</span>
                <a href="{{ $announcements->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$announcements->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
            </div>
        @endif
    </div>
</x-mobile-layout>
