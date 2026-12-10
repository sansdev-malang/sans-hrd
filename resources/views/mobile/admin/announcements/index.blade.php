@php
    $canManageAnnouncements = auth()->check() && !auth()->user()->isLeadership();
    $activeCategory = strtolower((string) request('category', 'all'));
    $searchQuery = trim((string) request('search', ''));
    $categories = [
        'all' => 'Semua',
        'umum' => 'Umum',
        'kepegawaian' => 'Kepegawaian',
        'akademik' => 'Akademik',
        'penting' => 'Penting',
    ];
@endphp

<x-mobile-layout :title="'Pengumuman'" :subtitle="$announcements->total() . ' pengumuman'" :backUrl="route('dashboard')">
    <div class="p-4 space-y-3.5"
         x-data="{
            category: '{{ $activeCategory }}',
            search: @js($searchQuery),
            loadingList: false,
            async loadList(cat = null) {
                if (cat !== null) this.category = cat;
                const params = new URLSearchParams();
                if (this.category && this.category !== 'all') params.set('category', this.category);
                if ((this.search || '').trim() !== '') params.set('search', this.search.trim());
                const url = '{{ route('announcements.index') }}' + (params.toString() ? ('?' + params.toString()) : '');
                this.loadingList = true;
                try {
                    const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const fresh = doc.getElementById('mobile-announcements-list');
                    const cur = document.getElementById('mobile-announcements-list');
                    if (fresh && cur) cur.innerHTML = fresh.innerHTML;
                    const freshSub = doc.getElementById('mobile-header-subtitle');
                    const curSub = document.getElementById('mobile-header-subtitle');
                    if (freshSub && curSub) curSub.textContent = freshSub.textContent;
                    window.history.replaceState({}, '', url);
                    window.lucide?.createIcons?.();
                } catch (e) {
                    window.location.href = url;
                } finally {
                    this.loadingList = false;
                }
            }
         }">

        @if($canManageAnnouncements)
        <!-- ACTIONS -->
        <div class="flex items-center justify-between gap-2">
            <form action="{{ route('announcements.sync') }}" method="POST">
                @csrf
                <button type="submit" class="h-10 px-4 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold flex items-center gap-1.5 active:scale-95 transition-transform">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sync Unit
                </button>
            </form>
            <a href="{{ route('announcements.create') }}" class="h-10 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-sm active:scale-95 transition-transform">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Baru
            </a>
        </div>
        @endif

        <!-- SEARCH & CATEGORY FILTER CARD -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 shadow-2xs space-y-3">
            <form @submit.prevent="loadList()" class="flex items-center gap-2">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="text" x-model="search" placeholder="Cari pengumuman..."
                           class="w-full h-10 pl-8 pr-8 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-xs text-slate-800 dark:text-zinc-100 placeholder:text-slate-400 focus:outline-none focus:border-[#009846]">
                    <button type="button" x-show="(search || '').trim().length > 0" x-cloak @click="search = ''; loadList()"
                            class="w-6 h-6 rounded-full text-slate-400 hover:text-slate-600 flex items-center justify-center absolute right-1.5 top-1/2 -translate-y-1/2" aria-label="Reset pencarian">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
                <button type="submit" class="h-10 px-3.5 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold shrink-0 active:scale-95 transition-transform">
                    Cari
                </button>
            </form>

            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 no-scrollbar">
                @foreach($categories as $catKey => $catLabel)
                    <button type="button" @click="loadList('{{ $catKey }}')"
                            :class="category === '{{ $catKey }}' ? 'bg-[#009846] text-white shadow-xs' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'"
                            class="px-3 py-1.5 rounded-full text-[11px] font-extrabold whitespace-nowrap transition-colors">
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>
        </section>

        <!-- SKELETON WHEN FILTERING -->
        <div x-show="loadingList" x-cloak class="space-y-2.5">
            @for($sk = 0; $sk < 3; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-start gap-3 animate-pulse">
                    <div class="w-9 h-9 rounded-xl bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-3 w-20 rounded-full bg-slate-200 dark:bg-zinc-800"></div>
                        <div class="h-4 w-3/4 rounded-full bg-slate-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-full rounded-full bg-slate-100 dark:bg-zinc-800/70"></div>
                    </div>
                </div>
            @endfor
        </div>

        <!-- LIST -->
        <div id="mobile-announcements-list" x-show="!loadingList" class="space-y-3">
            <div class="space-y-2.5">
                @forelse($announcements as $ann)
                    @include('mobile.partials.announcement-card', ['ann' => $ann, 'canEdit' => $canManageAnnouncements])
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-10 px-6 text-center space-y-2">
                        <span class="w-11 h-11 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                            <i data-lucide="megaphone" class="w-5 h-5"></i>
                        </span>
                        <p class="text-xs font-extrabold text-slate-700 dark:text-zinc-200">
                            {{ $searchQuery !== '' || $activeCategory !== 'all' ? 'Tidak ada pengumuman yang cocok' : 'Belum ada pengumuman' }}
                        </p>
                    </div>
                @endforelse
            </div>

            @if($announcements->hasPages())
                <div class="flex items-center justify-between pt-1">
                    <a href="{{ $announcements->previousPageUrl() ?: '#' }}"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $announcements->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">{{ $announcements->currentPage() }} / {{ $announcements->lastPage() }}</span>
                    <a href="{{ $announcements->nextPageUrl() ?: '#' }}"
                       class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$announcements->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        </div>
    </div>
</x-mobile-layout>
