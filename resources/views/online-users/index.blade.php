<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4 text-left"
         x-data="{
             sessions: @js($sessions),
             unitSummaries: @js($unitSummaries),
             stats: @js($stats),
             unitFilter: @js($unitFilter),
             onlySuspicious: false,
             minutes: {{ (int) $minutes }},
             search: @js($search),
             autoRefresh: true,
             loading: false,
             timerId: null,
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
             },
             init() {
                 this.timerId = setInterval(() => {
                     if (this.autoRefresh && !this.confirmModal) {
                         this.refreshNow();
                     }
                 }, 15000);
             }
         }">

        <!-- Header -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Pengguna Sedang Online</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Pantau user aktif, perangkat, browser, IP address, dan keluarkan sesi lintas HRD/Yayasan, PAUD, SD, &amp; SMP.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer select-none">
                    <input type="checkbox" x-model="autoRefresh" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Auto-refresh (15 dtk)</span>
                </label>

                <button type="button"
                        @click="refreshNow()"
                        :disabled="loading"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:opacity-90 disabled:opacity-60 transition-opacity cursor-pointer">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="loading ? 'animate-spin' : ''"></i>
                    <span x-text="loading ? 'Memuat...' : 'Segarkan'">Segarkan</span>
                </button>
            </div>
        </section>

        <!-- Filter Unit, Rentang Aktif & Pencarian -->
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3.5 sm:p-4 shadow-sm space-y-3">
            <!-- Baris 1: Tab Unit + Filter Mencurigakan -->
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80">
                    <button type="button"
                            @click="unitFilter = 'all'"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                            :class="unitFilter === 'all'
                                ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 shadow-sm'
                                : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'">
                        Semua (<span x-text="sessions.length"></span>)
                    </button>

                    <template x-for="u in unitSummaries" :key="u.unit_key">
                        <button type="button"
                                @click="unitFilter = (unitFilter === u.unit_key ? 'all' : u.unit_key)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                                :class="unitFilter === u.unit_key
                                    ? 'bg-emerald-600 text-white shadow-sm'
                                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'">
                            <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="u.ok ? (unitFilter === u.unit_key ? 'bg-white' : 'bg-emerald-500') : 'bg-rose-500'"></span>
                            <span x-text="u.unit_name"></span>
                            <span class="opacity-80" x-text="'(' + (u.ok ? u.count : '!') + ')'"></span>
                        </button>
                    </template>
                </div>

                <div class="flex items-center gap-2.5">
                    <button type="button"
                            @click="onlySuspicious = !onlySuspicious"
                            class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold transition-all cursor-pointer shrink-0"
                            :class="onlySuspicious
                                ? 'bg-rose-600 text-white shadow-sm'
                                : (stats.suspicious_count > 0
                                    ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800'
                                    : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700')">
                        <i data-lucide="alert-triangle" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>Mencurigakan (<span x-text="stats.suspicious_count || 0"></span>)</span>
                    </button>
                </div>
            </div>

            <!-- Baris 2: Pencarian + Rentang Aktif -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex items-center gap-2 flex-1 md:max-w-md h-9 px-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 focus-within:ring-2 focus-within:ring-indigo-500/30">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <input type="text"
                           x-model="search"
                           placeholder="Cari nama, email, IP, perangkat..."
                           class="w-full bg-transparent border-none p-0 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-0">
                    <button type="button" x-show="search" @click="search = ''" class="text-slate-400 hover:text-slate-600 shrink-0">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80">
                        @foreach($allowedWindows as $winMin => $winLabel)
                            <button type="button"
                                    @click="changeWindow({{ $winMin }})"
                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold transition-all cursor-pointer whitespace-nowrap"
                                    :class="minutes === {{ $winMin }}
                                        ? 'bg-indigo-600 text-white shadow-sm'
                                        : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'">
                                {{ $winLabel }}
                            </button>
                        @endforeach
                    </div>
                    <span class="text-[11px] text-slate-400 font-mono whitespace-nowrap" x-text="stats.checked_at"></span>
                </div>
            </div>
        </section>

        <!-- Tabel Sesi Online -->
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                    Daftar Sesi Aktif (<span x-text="filteredSessions.length"></span>)
                </h3>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                    <span x-text="stats.unique_users"></span> akun &bull; <span x-text="stats.mobile_count"></span> HP/Tablet &bull; <span x-text="stats.desktop_count"></span> Desktop
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[880px]">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="py-3 px-4">Pengguna</th>
                            <th class="py-3 px-3">Unit / Portal</th>
                            <th class="py-3 px-3">Perangkat &amp; Browser</th>
                            <th class="py-3 px-3">IP Address</th>
                            <th class="py-3 px-3">Aktivitas Terakhir</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        <template x-if="filteredSessions.length === 0">
                            <tr>
                                <td colspan="6" class="py-10 text-center text-slate-500 dark:text-slate-400">
                                    Tidak ada pengguna yang cocok dalam rentang waktu aktif yang dipilih.
                                </td>
                            </tr>
                        </template>

                        <template x-for="sess in filteredSessions" :key="sess.unit_key + ':' + sess.session_id">
                            <tr class="transition-colors"
                                :class="sess.is_suspicious ? 'bg-rose-50/40 dark:bg-rose-950/20 hover:bg-rose-50/70' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/30'">
                                <td class="py-3.5 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-bold text-slate-900 dark:text-slate-100" x-text="sess.name"></span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300"
                                              x-text="sess.role_label"></span>
                                        <span x-show="sess.user_session_count > 1"
                                              class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300"
                                              x-text="sess.user_session_count + ' Sesi'"></span>
                                        <template x-for="flag in (sess.anomaly_flags || [])" :key="flag.code">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                                  :class="flag.level === 'high'
                                                      ? 'bg-rose-100 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800'
                                                      : 'bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800'"
                                                  x-text="flag.label"></span>
                                        </template>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="sess.email"></p>
                                </td>

                                <td class="py-3.5 px-3">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold"
                                          :class="sess.unit_key === 'hrd'
                                              ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/70'
                                              : 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200/70 dark:border-sky-800/70'"
                                          x-text="sess.unit_name"></span>
                                </td>

                                <td class="py-3.5 px-3">
                                    <div class="flex items-start gap-2" :title="sess.user_agent">
                                        <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
                                              :class="sess.device_type === 'mobile' || sess.device_type === 'tablet'
                                                  ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'
                                                  : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'">
                                            <template x-if="sess.device_type === 'mobile'">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>
                                            </template>
                                            <template x-if="sess.device_type === 'tablet'">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="16" height="20" x="4" y="2" rx="2" ry="2"/><line x1="12" x2="12.01" y1="18" y2="18"/></svg>
                                            </template>
                                            <template x-if="sess.device_type !== 'mobile' && sess.device_type !== 'tablet'">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                                            </template>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-800 dark:text-slate-100" x-text="sess.device_label + ' • ' + sess.os"></p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="sess.browser"></p>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3.5 px-3">
                                    <span class="font-mono text-[11px] font-semibold px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200"
                                          x-text="sess.ip_address"></span>
                                </td>

                                <td class="py-3.5 px-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full shrink-0"
                                              :class="sess.is_live_online ? 'bg-emerald-500' : 'bg-amber-400'"></span>
                                        <span class="font-bold"
                                              :class="sess.is_live_online ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-200'"
                                              x-text="sess.last_seen_human"></span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 font-mono mt-0.5" x-text="sess.last_activity_wib"></p>
                                </td>

                                <td class="py-3.5 px-4 text-right">
                                    <template x-if="sess.is_current_session">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                            Sesi Anda Saat Ini
                                        </span>
                                    </template>
                                    <template x-if="!sess.is_current_session">
                                        <button type="button"
                                                @click="openForceLogout(sess)"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800/80 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold transition-colors cursor-pointer">
                                            Force Logout
                                        </button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Modal Konfirmasi Force Logout -->
        <div x-show="confirmModal"
             x-cloak
             @keydown.escape.window="confirmModal = false"
             style="z-index: 9990;"
             class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
            <div @click.away="confirmModal = false"
                 class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Keluarkan Sesi Pengguna</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="targetSession ? targetSession.unit_name : ''"></p>
                        </div>
                    </div>
                    <button type="button" @click="confirmModal = false" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('online-users.force-logout') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="unit_key" :value="targetSession ? targetSession.unit_key : ''">
                    <input type="hidden" name="session_id" :value="(targetSession && logoutScope === 'single') ? targetSession.session_id : ''">
                    <input type="hidden" name="user_id" :value="targetSession ? targetSession.user_id : ''">
                    <input type="hidden" name="minutes" :value="minutes">
                    <input type="hidden" name="unit" :value="unitFilter">
                    <input type="hidden" name="search" :value="search">

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs space-y-1">
                        <p class="font-bold text-slate-900 dark:text-slate-100" x-text="targetSession ? targetSession.name : ''"></p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400" x-text="targetSession ? (targetSession.email + ' • ' + targetSession.role_label) : ''"></p>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 pt-1">
                            Perangkat: <strong x-text="targetSession ? targetSession.device_summary : ''"></strong>
                            &bull; IP: <strong class="font-mono" x-text="targetSession ? targetSession.ip_address : ''"></strong>
                        </p>
                    </div>

                    <div x-show="targetSession && targetSession.user_session_count > 1" class="space-y-2">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Pilih cakupan Force Logout:</p>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 cursor-pointer text-xs">
                            <input type="radio" x-model="logoutScope" value="single" class="text-rose-600 focus:ring-rose-500">
                            <span>Putus <strong>perangkat ini saja</strong></span>
                        </label>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800 cursor-pointer text-xs">
                            <input type="radio" x-model="logoutScope" value="all" class="text-rose-600 focus:ring-rose-500">
                            <span>Putus <strong>semua sesi akun ini</strong> di unit <strong x-text="targetSession ? targetSession.unit_name : ''"></strong></span>
                        </label>
                    </div>

                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                        Pengguna akan otomatis ter-logout dan diminta login kembali pada permintaan berikutnya.
                    </p>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="confirmModal = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">
                            Ya, Force Logout
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
