<x-mobile-layout :title="'Layanan SDM'" :subtitle="'Pusat Pengaduan & Tiket'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        activeTab: 'all',
        selectedTicket: null,
        replyText: '',
        tickets: [
            { id: 'TKT-1042', sender: 'Budi Santoso, S.Pd', unit: 'SD', category: 'Koreksi Presensi', subject: 'Keterlambatan saat Hujan Lebat & Pemadaman', message: 'Assalamualaikum Admin, mesin fingerprint sempat mati karena listrik padam di unit pagi ini sehingga jam hadir tidak tercatat otomatis.', date: '2 Jam Lalu', status: 'open', chat: [{ sender: 'Budi Santoso', role: 'Pegawai', text: 'Mohon bantuannya untuk verifikasi absen pagi tanggal 25.', time: '07:45' }] },
            { id: 'TKT-1041', sender: 'Siti Aminah, S.Pd', unit: 'PAUD', category: 'Cuti / Izin', subject: 'Lampiran Surat Dokter Rawat Inap', message: 'Surat keterangan dokter baru saja terbit hari ini, izin menyusul untuk cuti sakit 3 hari kemarin.', date: 'Kemarin', status: 'pending', chat: [{ sender: 'Siti Aminah', role: 'Pegawai', text: 'Apakah dokumen sudah cukup jelas terbaca?', time: '14:20' }] },
            { id: 'TKT-1039', sender: 'Ahmad Fauzi, M.Pd', unit: 'SMP', category: 'Payroll & Slip Gaji', subject: 'Pertanyaan Tunjangan Piket Ekstra', message: 'Terima kasih banyak admin, rincian tunjangan lembur ekstra sudah masuk di slip gaji bulan ini.', date: '3 Hari Lalu', status: 'resolved', chat: [{ sender: 'Admin HRD', role: 'HRD', text: 'Sudah kami sesuaikan pada komponen tunjangan piket periode berjalan.', time: '11:00' }] }
        ],
        get filteredTickets() {
            if (this.activeTab === 'all') return this.tickets;
            return this.tickets.filter(t => t.status === this.activeTab);
        },
        sendReply() {
            if (!this.replyText.trim() || !this.selectedTicket) return;
            this.selectedTicket.chat.push({ sender: '{{ addslashes(auth()->user()->name) }}', role: 'HRD', text: this.replyText.trim(), time: 'Baru saja' });
            this.selectedTicket.status = 'pending';
            this.replyText = '';
        },
        markResolved(ticket) {
            ticket.status = 'resolved';
        }
    }">
        <!-- KPI CHIPS -->
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Tiket Baru</p>
                <p class="text-lg font-extrabold text-amber-600 mt-0.5" x-text="tickets.filter(t => t.status === 'open').length"></p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Diproses</p>
                <p class="text-lg font-extrabold text-sky-600 mt-0.5" x-text="tickets.filter(t => t.status === 'pending').length"></p>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3">
                <p class="text-[10px] font-bold text-slate-400 uppercase">Selesai</p>
                <p class="text-lg font-extrabold text-[#009846] mt-0.5" x-text="tickets.filter(t => t.status === 'resolved').length"></p>
            </div>
        </div>

        <!-- STATUS FILTER CHIPS -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <button type="button" @click="activeTab = 'all'" :class="activeTab === 'all' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Semua</button>
            <button type="button" @click="activeTab = 'open'" :class="activeTab === 'open' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Baru</button>
            <button type="button" @click="activeTab = 'pending'" :class="activeTab === 'pending' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Diproses</button>
            <button type="button" @click="activeTab = 'resolved'" :class="activeTab === 'resolved' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Selesai</button>
        </div>

        <!-- TICKETS -->
        <div class="space-y-2.5">
            <template x-for="t in filteredTickets" :key="t.id">
                <button type="button" @click="selectedTicket = t"
                        class="w-full text-left bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2 active:scale-[0.99] transition-transform">
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold font-mono" x-text="t.id + ' • ' + t.unit"></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                              :class="{
                                  'bg-amber-50 text-amber-700': t.status === 'open',
                                  'bg-sky-50 text-sky-700': t.status === 'pending',
                                  'bg-emerald-50 text-[#009846]': t.status === 'resolved'
                              }"
                              x-text="t.status === 'open' ? 'Baru' : (t.status === 'pending' ? 'Proses' : 'Selesai')"></span>
                    </div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug" x-text="t.subject"></h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 line-clamp-2" x-text="t.message"></p>
                    <div class="flex items-center justify-between text-[10px] font-bold text-slate-400 pt-1">
                        <span x-text="t.sender"></span>
                        <span x-text="t.date"></span>
                    </div>
                </button>
            </template>
        </div>

        <!-- TICKET DETAIL BOTTOM SHEET -->
        <template x-teleport="body">
            <div x-show="selectedTicket" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="selectedTicket = null">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-4 max-h-[85vh] overflow-y-auto safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <template x-if="selectedTicket">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="text-[10px] font-extrabold text-[#009846] font-mono" x-text="selectedTicket.id + ' • ' + selectedTicket.category"></span>
                                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5" x-text="selectedTicket.subject"></h3>
                                    <p class="text-xs text-slate-500" x-text="selectedTicket.sender + ' (Unit ' + selectedTicket.unit + ')'"></p>
                                </div>
                                <button type="button" @click="markResolved(selectedTicket)"
                                        class="px-3 h-8 rounded-full bg-emerald-50 text-[#009846] text-[11px] font-extrabold shrink-0">
                                    Tandai Selesai
                                </button>
                            </div>

                            <div class="bg-slate-50 dark:bg-zinc-800/70 rounded-2xl p-3.5 text-xs text-slate-700 dark:text-zinc-200 leading-relaxed" x-text="selectedTicket.message"></div>

                            <div class="space-y-2">
                                <template x-for="(msg, idx) in selectedTicket.chat" :key="idx">
                                    <div class="p-3 rounded-2xl border border-slate-200/70 dark:border-zinc-800 text-xs space-y-1">
                                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-400">
                                            <span x-text="msg.sender + ' (' + msg.role + ')'"></span>
                                            <span x-text="msg.time"></span>
                                        </div>
                                        <p class="text-slate-700 dark:text-zinc-200" x-text="msg.text"></p>
                                    </div>
                                </template>
                            </div>

                            <div class="flex gap-2">
                                <input type="text" x-model="replyText" placeholder="Tulis balasan cepat..."
                                       class="flex-1 h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-white">
                                <button type="button" @click="sendReply()" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Kirim</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
