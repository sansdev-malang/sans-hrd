<x-mobile-layout :title="'Pengguna Online'" :subtitle="'Lintas Unit (Super Admin)'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5"
         x-data="{
             sessions: @js($sessions),
             unitSummaries: @js($unitSummaries),
             stats: @js($stats),
             unitFilter: @js($unitFilter),
             onlySuspicious: false,
             minutes: {{ (int) $minutes }},
             search: @js($search),
             loading: false,
             confirmModal: false,
             targetSession: null,
             logoutScope: 'single',
             get filteredSessions() {
                 const q = (this.search || '').toLowerCase().trim();
                 return this.sessions.filter(s => {
                     if (this.onlySuspicious && !s.is_suspicious) return false;
                     if (this.unitFilter !== 'all' && s.unit_key !== this.unitFilter) return false;
                     if (!q) return true;
                     return (s.name || '').toLowerCase().includes(q)
                         || (s.email || '').toLowerCase().includes(q)
                         || (s.role_label || '').toLowerCase().includes(q)
                         || (s.ip_address || '').toLowerCase().includes(q)
                         || (s.device_summary || '').toLowerCase().includes(q)
                         || (s.unit_name || '').toLowerCase().includes(q);
                 });
             },
             async refreshNow() {
                 if (this.loading) return;
                 this.loading = true;
                 try {
                     const params = new URLSearchParams({
                         ajax: '1',
                         minutes: String(this.minutes),
                         unit: 'all',
                         search: ''
                     });
                     const res = await fetch('{{ route('online-users.index') }}?' + params.toString(), {
                         headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                     });
                     if (res.ok) {
                         const json = await res.json();
                         if (json.success && json.data) {
                             this.sessions = json.data.sessions || [];
                             this.unitSummaries = json.data.unitSummaries || [];
                             this.stats = json.data.stats || this.stats;
                         }
                     }
                 } catch (e) {
                     console.error(e);
                 } finally {
                     this.loading = false;
                 }
             },
             changeWindow(val) {
                 this.minutes = Number(val);
                 this.refreshNow();
             },
             openForceLogout(sess) {
                 this.targetSession = sess;
                 this.logoutScope = 'single';
                 this.confirmModal = true;
             }
         }">

        <!-- Filter Unit, Search, Rentang Aktif & Refresh (Kontras Jelas) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-3.5 space-y-2.5 shadow-2xs">
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-2 flex-1 h-9 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <input type="text"
                           x-model="search"
                           placeholder="Cari nama, email, IP, perangkat..."
                           class="w-full bg-transparent border-none p-0 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-0">
                    <button type="button" x-show="search" @click="search = ''" class="text-slate-400 shrink-0">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
                <button type="button"
                        @click="refreshNow()"
                        :disabled="loading"
                        class="h-9 px-3 rounded-xl bg-emerald-600 text-white text-xs font-bold flex items-center gap-1.5 shrink-0 active:scale-95 transition-transform">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="loading ? 'animate-spin' : ''"></i>
                    <span x-text="loading ? '...' : 'Segarkan'"></span>
                </button>
            </div>

            <!-- Unit Tabs (1 baris swipeable) -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                <button type="button"
                        @click="unitFilter = 'all'"
                        class="px-2.5 py-1 rounded-xl text-[11px] font-bold transition-colors shrink-0 whitespace-nowrap"
                        :class="unitFilter === 'all'
                            ? 'bg-slate-900 dark:bg-zinc-100 text-white dark:text-zinc-900'
                            : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'">
                    Semua (<span x-text="sessions.length"></span>)
                </button>
                <template x-for="u in unitSummaries" :key="u.unit_key">
                    <button type="button"
                            @click="unitFilter = (unitFilter === u.unit_key ? 'all' : u.unit_key)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[11px] font-bold transition-colors shrink-0 whitespace-nowrap"
                            :class="unitFilter === u.unit_key
                                ? 'bg-emerald-600 text-white'
                                : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="u.ok ? (unitFilter === u.unit_key ? 'bg-white' : 'bg-emerald-500') : 'bg-rose-500'"></span>
                        <span x-text="u.unit_name"></span>
                        <span x-text="'(' + (u.ok ? u.count : '!') + ')'"></span>
                    </button>
                </template>
                <button type="button"
                        @click="onlySuspicious = !onlySuspicious"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[11px] font-bold transition-colors shrink-0 whitespace-nowrap"
                        :class="onlySuspicious
                            ? 'bg-rose-600 text-white'
                            : (stats.suspicious_count > 0
                                ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800'
                                : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300')">
                    <span>Mencurigakan (<span x-text="stats.suspicious_count || 0"></span>)</span>
                </button>
            </div>

            <!-- Rentang Aktif (5 kolom rata) -->
            <div class="grid grid-cols-5 gap-1 p-1 rounded-2xl bg-slate-100 dark:bg-zinc-800">
                @foreach($allowedWindows as $winMin => $winLabel)
                    <button type="button"
                            @click="changeWindow({{ $winMin }})"
                            class="py-1.5 rounded-xl text-[11px] font-bold text-center whitespace-nowrap transition-all"
                            :class="minutes === {{ $winMin }}
                                ? 'bg-indigo-600 text-white shadow-sm'
                                : 'text-slate-600 dark:text-zinc-300'">
                        {{ $winLabel }}
                    </button>
                @endforeach
            </div>
        </section>

        <!-- Daftar Sesi -->
        <section class="space-y-2.5">
            <div class="px-1 flex items-center justify-between text-[11px] text-slate-500 dark:text-zinc-400">
                <span class="font-bold">Menampilkan <span x-text="filteredSessions.length"></span> sesi</span>
                <span class="font-mono" x-text="'Update ' + stats.checked_at"></span>
            </div>

            <template x-if="filteredSessions.length === 0">
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center text-xs text-slate-500 dark:text-zinc-400">
                    Tidak ada sesi aktif yang sesuai filter.
                </div>
            </template>

            <template x-for="sess in filteredSessions" :key="sess.unit_key + ':' + sess.session_id">
                <div class="bg-white dark:bg-zinc-900 rounded-3xl p-4 space-y-2.5"
                     :class="sess.is_suspicious ? 'border border-rose-300 dark:border-rose-800' : 'border border-slate-200/80 dark:border-zinc-800'">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full shrink-0" :class="sess.is_live_online ? 'bg-emerald-500' : 'bg-amber-400'"></span>
                                <span class="text-xs font-extrabold text-slate-900 dark:text-zinc-100 truncate" x-text="sess.name"></span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5" x-text="sess.email"></p>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold shrink-0"
                              :class="sess.unit_key === 'hrd' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300'"
                              x-text="sess.unit_name"></span>
                    </div>

                    <div x-show="(sess.anomaly_flags || []).length > 0" class="flex flex-wrap gap-1">
                        <template x-for="flag in (sess.anomaly_flags || [])" :key="flag.code">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                  :class="flag.level === 'high'
                                      ? 'bg-rose-100 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300'
                                      : 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300'"
                                  x-text="flag.label"></span>
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-[11px] bg-slate-50 dark:bg-zinc-950/60 rounded-2xl p-2.5 border border-slate-100 dark:border-zinc-800">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Perangkat</span>
                            <span class="font-semibold text-slate-700 dark:text-zinc-200" x-text="sess.device_label + ' • ' + sess.os"></span>
                            <span class="block text-[10px] text-slate-400" x-text="sess.browser"></span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">IP &amp; Aktif</span>
                            <span class="font-mono font-bold text-slate-700 dark:text-zinc-200" x-text="sess.ip_address"></span>
                            <span class="block text-[10px] font-semibold" :class="sess.is_live_online ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400'" x-text="sess.last_seen_human"></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-600 dark:text-zinc-300" x-text="sess.role_label"></span>

                        <template x-if="sess.is_current_session">
                            <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">Sesi Anda Saat Ini</span>
                        </template>
                        <template x-if="!sess.is_current_session">
                            <button type="button"
                                    @click="openForceLogout(sess)"
                                    class="px-3 py-1.5 rounded-xl border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-[11px] font-bold active:scale-95 transition-transform">
                                Force Logout
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </section>

        <!-- Bottom Sheet Konfirmasi Force Logout -->
        <div x-show="confirmModal"
             x-cloak
             style="z-index: 9990;"
             class="fixed inset-0 flex items-end justify-center bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="confirmModal = false"
                 class="w-full max-w-lg rounded-t-3xl bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 shadow-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Keluarkan Sesi Pengguna</h3>
                    <button type="button" @click="confirmModal = false" class="p-1.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('online-users.force-logout') }}" class="space-y-3.5">
                    @csrf
                    <input type="hidden" name="unit_key" :value="targetSession ? targetSession.unit_key : ''">
                    <input type="hidden" name="session_id" :value="(targetSession && logoutScope === 'single') ? targetSession.session_id : ''">
                    <input type="hidden" name="user_id" :value="targetSession ? targetSession.user_id : ''">
                    <input type="hidden" name="minutes" :value="minutes">
                    <input type="hidden" name="unit" :value="unitFilter">
                    <input type="hidden" name="search" :value="search">

                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs space-y-0.5">
                        <p class="font-bold text-slate-900 dark:text-zinc-100" x-text="targetSession ? (targetSession.name + ' (' + targetSession.unit_name + ')') : ''"></p>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400" x-text="targetSession ? targetSession.device_summary : ''"></p>
                        <p class="text-[11px] font-mono text-slate-500 dark:text-zinc-400" x-text="targetSession ? targetSession.ip_address : ''"></p>
                    </div>

                    <div x-show="targetSession && targetSession.user_session_count > 1" class="space-y-2 text-xs">
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-zinc-800">
                            <input type="radio" x-model="logoutScope" value="single" class="text-rose-600">
                            <span>Putus perangkat ini saja</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-zinc-800">
                            <input type="radio" x-model="logoutScope" value="all" class="text-rose-600">
                            <span>Putus semua sesi akun ini</span>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-2xl bg-rose-600 text-white text-xs font-bold">
                        Ya, Force Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
