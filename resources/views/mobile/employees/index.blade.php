@php
    $isMutTab = ($activeTab ?? 'employees') === 'mutations';
    $currUnit = request('unit');
    $currStatus = request('status');
    $totalRaw = count($rawEmployees ?? []);
@endphp

<x-mobile-layout :title="'Data Pegawai'" :subtitle="($isMutTab ? 'Riwayat Mutasi (' . ($mutationCount ?? 0) . ')' : ($employees->total() . ' Pegawai'))">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{
        detailEmp: null,
        previewPhoto: null,
        showMutateSheet: false,
        showExportSheet: false,
        showAccountSheet: {{ $errors->any() && old('_create_account_emp') ? 'true' : 'false' }},
        accountEmp: {!! old('_create_account_emp') ? old('_create_account_emp') : 'null' !!},
        accountEmailInput: '{{ old("email") }}',
        accountRoleInput: '{{ old("role", "manajemen") }}',
        selectedEmp: null,
        openDetail(emp) {
            this.detailEmp = emp;
        },
        openPhotoPreview(url, name = 'Pegawai', meta = '') {
            if (!url) return;
            this.previewPhoto = { url, name, meta };
        },
        openAccountSheet(emp) {
            this.accountEmp = emp;
            this.accountEmailInput = (emp && emp.email) ? emp.email : '';
            const code = emp && (emp.employee_type_code || (emp.employee_type ? emp.employee_type.code : ''));
            this.accountRoleInput = code === 'pimpinan' ? 'pimpinan' : 'manajemen';
            this.detailEmp = null;
            this.showAccountSheet = true;
        },
        openMutate(emp) {
            this.selectedEmp = emp;
            this.detailEmp = null;
            this.showMutateSheet = true;
            this.$nextTick(() => {
                if (window.initMobileMutateModal) window.initMobileMutateModal(emp);
            });
        }
    }">

        <!-- SEGMENTED TOP TABS -->
        <div data-ajax-sync="top-tabs" class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold">
            <a href="{{ route('employees.index') }}" data-ajax-link
               class="h-9 rounded-xl flex items-center justify-center {{ !$isMutTab ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">
                Pegawai
            </a>
            <a href="{{ route('employees.index', ['tab' => 'mutations']) }}" data-ajax-link
               class="h-9 rounded-xl flex items-center justify-center gap-1 {{ $isMutTab ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">
                <span>Mutasi</span>
                @if(($mutationCount ?? 0) > 0)
                    <span class="px-1.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-[#009846] dark:text-emerald-400 text-[9px]">{{ $mutationCount }}</span>
                @endif
            </a>
            <a href="{{ route('employees.diplomas') }}"
               class="h-9 rounded-xl flex items-center justify-center text-slate-600 dark:text-zinc-300">
                Ijazah PDF
            </a>
        </div>

        <div data-ajax-results class="space-y-3.5">
        @if($isMutTab)
            <!-- MUTATION HISTORY TAB -->
            <form method="GET" action="{{ route('employees.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="mutations">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari pegawai atau No SK..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </form>

            <div class="space-y-3">
                @forelse($mutations ?? [] as $mut)
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $mut->employee_name }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400">TMT: {{ $mut->mutation_date?->format('d M Y') ?? '-' }}</p>
                            </div>
                            @if($mut->sk_number)
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 font-mono text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0">
                                    {{ $mut->sk_number }}
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 text-xs font-bold">
                            <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200">
                                {{ $mut->fromSchoolUnit->name ?? '-' }}
                            </span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-[#009846] shrink-0"></i>
                            <span class="px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400">
                                {{ $mut->toSchoolUnit->name ?? '-' }}
                            </span>
                        </div>

                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                            Jabatan: {{ $mut->from_position ?: '-' }} → <strong class="text-slate-800 dark:text-slate-200">{{ $mut->to_position ?: '-' }}</strong>
                        </p>
                        @if($mut->notes)
                            <p class="text-[11px] italic text-slate-400">{{ $mut->notes }}</p>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                        Belum ada riwayat mutasi pegawai lintas unit.
                    </div>
                @endforelse
            </div>

            @if($mutations && $mutations->hasPages())
                <div class="flex items-center justify-between pt-1">
                    <a href="{{ $mutations->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $mutations->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500">{{ $mutations->currentPage() }} / {{ $mutations->lastPage() }}</span>
                    <a href="{{ $mutations->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$mutations->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        @else
            <!-- EMPLOYEES LIST TAB -->
            <form method="GET" action="{{ route('employees.index') }}" class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIY, email..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                @if($currUnit) <input type="hidden" name="unit" value="{{ $currUnit }}"> @endif
                @if($currStatus) <input type="hidden" name="status" value="{{ $currStatus }}"> @endif
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
                <button type="button" @click="showExportSheet = true"
                        class="h-11 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-200 flex items-center justify-center shrink-0"
                        title="Ekspor">
                    <i data-lucide="download" class="w-4 h-4"></i>
                </button>
            </form>

            <!-- UNIT HORIZONTAL CHIPS -->
            <div data-ajax-links class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                <a href="{{ route('employees.index', array_filter(['search' => request('search'), 'status' => $currStatus])) }}"
                   class="px-3.5 h-8 rounded-full flex items-center gap-1.5 text-[11px] font-extrabold whitespace-nowrap {{ !$currUnit ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    <span>Semua</span>
                </a>
                @foreach($schoolUnits as $su)
                    @php $cnt = $unitCounts[$su->id] ?? 0; @endphp
                    <a href="{{ route('employees.index', array_filter(['unit' => $su->id, 'search' => request('search'), 'status' => $currStatus])) }}"
                       class="px-3.5 h-8 rounded-full flex items-center gap-1.5 text-[11px] font-extrabold whitespace-nowrap {{ (string) $currUnit === (string) $su->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                        <span>{{ $su->name }}</span>
                        <span class="opacity-75 font-mono">({{ $cnt }})</span>
                    </a>
                @endforeach
            </div>

            <!-- STATUS CHIPS -->
            <div data-ajax-links class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                @foreach(['' => 'Semua Status', 'active' => 'Aktif', 'leave' => 'Cuti', 'inactive' => 'Nonaktif'] as $sv => $sl)
                    <a href="{{ route('employees.index', array_filter(['unit' => $currUnit, 'search' => request('search'), 'status' => $sv ?: null])) }}"
                       class="px-3 h-7 rounded-full flex items-center text-[10px] font-bold whitespace-nowrap {{ (string) $currStatus === (string) $sv ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900' : 'bg-slate-200/60 dark:bg-zinc-800/70 text-slate-600 dark:text-zinc-300' }}">
                        {{ $sl }}
                    </a>
                @endforeach
            </div>

            <!-- EMPLOYEE CARD FEED -->
            <div class="space-y-2.5">
                @forelse($employees as $emp)
                    @php
                        $s = strtolower(trim((string) ($emp['status'] ?? 'active')));
                        $isActive = in_array($s, ['active', 'aktif', '1', 'true'], true);
                        $isLeave = in_array($s, ['leave', 'cuti'], true);
                        $photoUrl = !empty($emp['photo_url'])
                            ? $emp['photo_url']
                            : (!empty($emp['photo'])
                                ? (str_contains($emp['photo'], 'photos/')
                                    ? rtrim($emp['unit_url'] ?? '', '/') . '/storage/' . ltrim($emp['photo'], '/')
                                    : rtrim($emp['unit_url'] ?? '', '/') . '/storage/photos/' . ltrim($emp['photo'], '/'))
                                : null);
                        $emp['photo_url'] = $photoUrl;
                        $rawName = $emp['name'] ?? 'Pegawai';
                        $initials = strtoupper(substr($rawName, 0, 2));
                    @endphp
                    <div @click='openDetail(@json($emp))'
                         role="button"
                         tabindex="0"
                         class="w-full text-left bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 flex items-center justify-between gap-3 active:scale-[0.98] transition-transform shadow-2xs cursor-pointer">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($photoUrl)
                                <button type="button"
                                        @click.stop="openPhotoPreview(@js($photoUrl), @js($rawName), @js(($emp['unit_name'] ?? '-') . (!empty($emp['position']) ? ' • ' . $emp['position'] : '')))"
                                        class="relative shrink-0 rounded-2xl overflow-hidden group focus:outline-none"
                                        title="Lihat foto profil">
                                    <img src="{{ $photoUrl }}" alt="{{ $rawName }}" class="w-11 h-11 rounded-2xl object-cover border border-slate-200/60 dark:border-zinc-800">
                                </button>
                            @else
                                <div class="w-11 h-11 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-sm flex items-center justify-center shrink-0">
                                    {{ $initials }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $rawName }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">
                                    {{ $emp['position'] ?? ($emp['subject_position'] ?? ($emp['employee_type']['name'] ?? '-')) }}
                                </p>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-[9px] font-extrabold uppercase">
                                        {{ $emp['unit_name'] ?? '-' }}
                                    </span>
                                    @if(auth()->user()->isSuperAdmin() && !empty($emp['is_central']))
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold {{ !empty($emp['has_account']) ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300' }}">
                                            {{ !empty($emp['has_account']) ? 'Akun Aktif' : 'Belum Ada Akun' }}
                                        </span>
                                    @endif
                                    @if(!empty($emp['zkteco_uid']))
                                        <span class="text-[10px] font-mono text-slate-400">PIN {{ $emp['zkteco_uid'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-1.5 shrink-0">
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold {{ $isActive ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : ($isLeave ? 'bg-amber-50 text-amber-600' : 'bg-rose-50 text-rose-600') }}">
                                {{ $isActive ? 'Aktif' : ($isLeave ? 'Cuti' : 'Nonaktif') }}
                            </span>
                            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                        Tidak ada pegawai ditemukan.
                    </div>
                @endforelse
            </div>

            <!-- PAGINATION -->
            @if($employees->hasPages())
                <div class="flex items-center justify-between pt-1">
                    <a href="{{ $employees->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $employees->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500">{{ $employees->currentPage() }} / {{ $employees->lastPage() }}</span>
                    <a href="{{ $employees->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$employees->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        @endif
        </div>

        <!-- BOTTOM SHEET: DETAIL PEGAWAI & AKSI -->
        <div x-show="detailEmp" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="detailEmp = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <template x-if="detailEmp && detailEmp.photo_url">
                            <button type="button"
                                    @click="openPhotoPreview(detailEmp.photo_url, detailEmp.name, (detailEmp.unit_name || '-') + (detailEmp.position ? ' • ' + detailEmp.position : ''))"
                                    class="shrink-0 rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-700 focus:outline-none"
                                    title="Perbesar foto">
                                <img :src="detailEmp.photo_url" :alt="detailEmp.name" class="w-14 h-14 object-cover">
                            </button>
                        </template>
                        <template x-if="detailEmp && !detailEmp.photo_url">
                            <div class="w-14 h-14 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-lg flex items-center justify-center shrink-0"
                                 x-text="(detailEmp.name || 'PG').substring(0, 2).toUpperCase()"></div>
                        </template>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold uppercase" x-text="detailEmp?.unit_name"></span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] font-bold" x-text="detailEmp?.employee_type?.name || '-'"></span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white mt-1 truncate" x-text="detailEmp?.name"></h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400 truncate" x-text="detailEmp?.position || detailEmp?.subject_position || '-'"></p>
                        </div>
                    </div>
                    <button type="button" @click="detailEmp = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500 shrink-0">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- INFORMASI UMUM -->
                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-200/70 dark:border-zinc-800">Informasi Umum</p>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Email</span><span class="font-semibold truncate" x-text="detailEmp?.email || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">No. HP / WA</span><span class="font-mono" x-text="detailEmp?.phone || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Jenis Kelamin</span><span class="font-semibold" x-text="detailEmp?.gender === 'Male' ? 'Laki-laki' : (detailEmp?.gender === 'Female' ? 'Perempuan' : '-')"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Tempat, Tgl Lahir</span><span class="font-semibold text-right" x-text="(detailEmp?.birth_place || '-') + ', ' + (detailEmp?.birth_date || '-')"></span></div>
                    <div class="pt-1 border-t border-slate-200/60 dark:border-zinc-800">
                        <span class="block text-[10px] font-bold uppercase text-slate-400 mb-0.5">Alamat</span>
                        <p class="text-xs text-slate-700 dark:text-zinc-200" x-text="detailEmp?.address || '-'"></p>
                    </div>
                </div>

                <!-- KEPEGAWAIAN & IDENTITAS -->
                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-200/70 dark:border-zinc-800">Kepegawaian &amp; Identitas</p>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Status Pegawai</span><span class="font-semibold" x-text="detailEmp?.employment_status || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Status Keaktifan</span><span class="font-bold" x-text="detailEmp?.status || 'Active'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Tugas Tambahan</span><span class="font-semibold text-right" x-text="detailEmp?.additional_position || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Masa Kerja</span><span class="font-semibold" x-text="detailEmp?.work_period || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Pangkat / Gol.</span><span class="font-semibold" x-text="detailEmp?.pangkat_golongan || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">PIN ZKTeco</span><span class="font-mono font-bold text-[#009846]" x-text="detailEmp?.zkteco_uid || '-'"></span></div>
                    @if(auth()->user()->isSuperAdmin())
                    <div class="flex justify-between gap-2 items-center">
                        <span class="text-slate-400">Metode Absensi</span>
                        <span class="font-semibold text-right text-[11px]"
                              x-text="detailEmp ? [
                                  (detailEmp.allow_machine_attendance !== false && detailEmp.allow_machine_attendance !== 0 && detailEmp.allow_machine_attendance !== '0') ? 'Mesin' : null,
                                  (detailEmp.allow_app_attendance !== false && detailEmp.allow_app_attendance !== 0 && detailEmp.allow_app_attendance !== '0') ? ('App (' + [(detailEmp.allow_app_checkin !== false && detailEmp.allow_app_checkin !== 0 && detailEmp.allow_app_checkin !== '0') ? 'In' : null, (detailEmp.allow_app_checkout !== false && detailEmp.allow_app_checkout !== 0 && detailEmp.allow_app_checkout !== '0') ? 'Out' : null].filter(Boolean).join('/') + ')') : null
                              ].filter(Boolean).join(' + ') : '-'"></span>
                    </div>
                    @endif
                    <div class="flex justify-between gap-2"><span class="text-slate-400">NIK</span><span class="font-mono font-semibold" x-text="detailEmp?.nik || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">NIY</span><span class="font-mono font-semibold" x-text="detailEmp?.niy || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">NUPTK</span><span class="font-mono font-semibold" x-text="detailEmp?.nuptk || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">No. UKG / NRG</span><span class="font-mono font-semibold" x-text="(detailEmp?.no_ukg || '-') + ' / ' + (detailEmp?.nrg || '-')"></span></div>
                </div>

                <!-- PENDIDIKAN & SK -->
                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-200/70 dark:border-zinc-800">Pendidikan &amp; SK</p>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Pendidikan</span><span class="font-semibold text-right" x-text="(detailEmp?.last_education || '-') + (detailEmp?.major ? ' (' + detailEmp.major + ')' : '')"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Tgl Mulai Tugas</span><span class="font-semibold" x-text="detailEmp?.task_start_date || '-'"></span></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-400">Info SK</span><span class="font-semibold text-right" x-text="(detailEmp?.last_sk_number || 'Tidak Ada SK') + (detailEmp?.last_sk_date ? ' (' + detailEmp.last_sk_date + ')' : '')"></span></div>
                </div>

                <!-- BERKAS IJAZAH PDF -->
                <template x-if="detailEmp && detailEmp.diplomas && detailEmp.diplomas.length">
                    <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Berkas Ijazah PDF</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="doc in detailEmp.diplomas" :key="doc.id + '-' + doc.level">
                                <a :href="'/employees/diplomas/' + (detailEmp.is_linked_unit_employee && detailEmp.linked_school_unit_id ? detailEmp.linked_school_unit_id : detailEmp.unit_id) + '/' + doc.id + '/download?preview=1'"
                                   target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 border border-[#009846]/20 text-[11px] font-extrabold">
                                    <span class="uppercase" x-text="doc.level"></span>
                                    <span class="text-[10px] opacity-75" x-text="doc.graduation_year ? '(' + doc.graduation_year + ')' : 'PDF'"></span>
                                </a>
                            </template>
                        </div>
                    </div>
                </template>

                @if(auth()->user()->isSuperAdmin())
                <template x-if="detailEmp && detailEmp.is_central && detailEmp.has_account">
                    <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 p-3 text-xs flex items-center justify-between gap-2">
                        <span class="font-bold text-[#009846] dark:text-emerald-400">Akun Login Aktif</span>
                        <span class="font-mono text-[11px] text-slate-700 dark:text-zinc-200 truncate" x-text="detailEmp.account_email + ' (' + (detailEmp.account_role || '-') + ')'"></span>
                    </div>
                </template>
                @endif

                <div class="grid grid-cols-2 gap-2.5">
                    @if(auth()->user()->isSuperAdmin())
                    <template x-if="detailEmp && detailEmp.is_central && !detailEmp.has_account">
                        <button type="button" @click="openAccountSheet(detailEmp)"
                                class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5">
                            <i data-lucide="user-plus" class="w-4 h-4"></i>
                            <span>Buat Akun</span>
                        </button>
                    </template>
                    @endif
                    <template x-if="detailEmp && !detailEmp.is_central && !detailEmp.is_linked_unit_employee">
                        <button type="button" @click="openMutate(detailEmp)"
                                class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5">
                            <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                            <span>Mutasi Unit</span>
                        </button>
                    </template>
                    <a :href="detailEmp ? '/employees/' + detailEmp.unit_id + '/' + detailEmp.id + '/edit' : '#'"
                       class="h-11 rounded-2xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-extrabold flex items-center justify-center gap-1.5">
                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                        <span>Edit Data</span>
                    </a>
                </div>
            </div>
        </div>

        @if(auth()->user()->isSuperAdmin())
        <!-- BOTTOM SHEET: BUAT AKUN LOGIN YAYASAN -->
        <div x-show="showAccountSheet" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="showAccountSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Buat Akun Login Yayasan</h3>
                        <p class="text-xs text-slate-500" x-text="accountEmp ? (accountEmp.name + ' • ' + (accountEmp.unit_name || 'YAYASAN')) : ''"></p>
                    </div>
                    <button type="button" @click="showAccountSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form method="POST" :action="accountEmp ? ('/employees/' + accountEmp.unit_id + '/' + accountEmp.id + '/create-account') : ''" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="_create_account_emp" :value="accountEmp ? JSON.stringify(accountEmp) : ''">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Email Login *</label>
                        <input type="email" name="email" x-model="accountEmailInput" required placeholder="nama@sans.dev"
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        @error('email')<p class="text-[10px] text-rose-500 font-semibold mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Hak Akses (Role) *</label>
                        <select name="role" x-model="accountRoleInput" required
                                class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <option value="manajemen">Manajemen Yayasan</option>
                            <option value="pimpinan">Pimpinan Yayasan</option>
                            <option value="kepala_sekolah">Kepala Sekolah</option>
                            <option value="waka">Wakil Kepala Sekolah</option>
                            <option value="hrd">Staf HRD</option>
                        </select>
                        @error('role')<p class="text-[10px] text-rose-500 font-semibold mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Password Login *</label>
                        <input type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter..."
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        @error('password')<p class="text-[10px] text-rose-500 font-semibold mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25">
                        Buat Akun Login
                    </button>
                </form>
            </div>
        </div>
        @endif

        <!-- BOTTOM SHEET: MUTASI LINTAS UNIT -->
        <div x-show="showMutateSheet" x-cloak class="fixed inset-0 z-[75] flex items-end justify-center">
            <div @click="showMutateSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Mutasi Pegawai Lintas Unit</h3>
                        <p class="text-xs text-slate-500" x-text="selectedEmp ? (selectedEmp.name + ' • Dari ' + selectedEmp.unit_name) : ''"></p>
                    </div>
                    <button type="button" @click="showMutateSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form method="POST" :action="selectedEmp ? '/employees/' + selectedEmp.unit_id + '/' + selectedEmp.id + '/mutate' : ''" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Unit Tujuan</label>
                            <select id="m_mutate_to_unit" name="to_school_unit_id" required
                                    onchange="window.loadMobileMutateTypes(this.value); window.refreshMobileMutateShifts(this.value);"
                                    class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                <option value="">Pilih...</option>
                                @foreach(($schoolUnits ?? collect())->filter(fn($u) => $u->isExternal()) as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tipe Pegawai</label>
                            <select id="m_mutate_type" name="employee_type_code" required
                                    class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                <option value="">Pilih unit...</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">TMT Mutasi</label>
                            <input type="date" name="mutation_date" value="{{ date('Y-m-d') }}" required
                                   class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Nomor SK</label>
                            <input type="text" name="sk_number" placeholder="Opsional"
                                   class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Jabatan Unit Tujuan</label>
                        <input type="text" id="m_mutate_position" name="position" list="m_unit_positions_datalist" placeholder="Pilih atau ketik jabatan baru..."
                               class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        <datalist id="m_unit_positions_datalist"></datalist>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Jadwal / Shift</label>
                            <select id="m_mutate_shift" name="working_shift_id"
                                    class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                <option value="">Atur Nanti</option>
                                @foreach($workingShifts ?? [] as $ws)
                                    <option value="{{ $ws->id }}">{{ $ws->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Skema Bonus</label>
                            <select name="bonus_schema_id"
                                    class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                <option value="">Default</option>
                                @foreach($bonusSchemas ?? [] as $bs)
                                    <option value="{{ $bs->id }}">{{ $bs->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <textarea name="notes" rows="2" placeholder="Catatan mutasi (opsional)..."
                              class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800"></textarea>

                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25">
                        Proses Mutasi Pegawai
                    </button>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET EXPORT -->
        <div x-show="showExportSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="showExportSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-3">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Ekspor Data Pegawai</h3>
                <a href="{{ route('employees.export.excel', request()->query()) }}" class="flex items-center gap-3 p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 text-[#009846] dark:text-emerald-400 font-extrabold text-xs">
                    <i data-lucide="file-spreadsheet" class="w-5 h-5"></i> Unduh Excel (.xlsx)
                </a>
                <a href="{{ route('employees.export.pdf', request()->query()) }}" class="flex items-center gap-3 p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 font-extrabold text-xs">
                    <i data-lucide="file-text" class="w-5 h-5"></i> Unduh PDF (.pdf)
                </a>
            </div>
        </div>

        <!-- POPUP PREVIEW FOTO PROFIL PEGAWAI (LIGHTBOX) -->
        <template x-teleport="body">
            <div x-show="previewPhoto" x-cloak @keydown.escape.window="previewPhoto = null"
                 class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs"
                 @click.self="previewPhoto = null">
                <div class="relative w-full max-w-sm bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden shadow-2xl">
                    <button type="button" @click="previewPhoto = null"
                            class="absolute top-3 right-3 z-10 w-9 h-9 rounded-full bg-black/60 text-white flex items-center justify-center">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                    <img :src="previewPhoto?.url" :alt="previewPhoto?.name" class="w-full max-h-[70vh] object-contain bg-black">
                    <div class="p-4 bg-zinc-900 text-white">
                        <p class="text-sm font-extrabold truncate" x-text="previewPhoto?.name"></p>
                        <p class="text-[11px] text-zinc-400 truncate mt-0.5" x-text="previewPhoto?.meta"></p>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        window.mobileMutatePositions = @json(collect($rawEmployees ?? [])->filter(fn($e) => empty($e['is_central']) && empty($e['is_linked_unit_employee']))->groupBy('unit_id')->map(fn($items) => $items->map(fn($e) => trim((string) ($e['position'] ?? $e['subject_position'] ?? '')))->filter()->unique()->sort()->values()->all())->all());
        window.mobileMutateShifts = @json(($workingShifts ?? collect())->map(fn($ws) => ['id' => $ws->id, 'name' => $ws->name, 'short_code' => $ws->short_code])->values()->all());
        window.mobileUnitNames = @json(($schoolUnits ?? collect())->pluck('name', 'id')->all());

        window.loadMobileMutateTypes = function(unitId, preferred = '') {
            const typeSel = document.getElementById('m_mutate_type');
            const dl = document.getElementById('m_unit_positions_datalist');
            if (dl) {
                const list = (window.mobileMutatePositions && window.mobileMutatePositions[String(unitId)]) || [];
                dl.innerHTML = list.map(p => `<option value="${p.replace(/"/g, '&quot;')}"></option>`).join('');
            }
            if (!typeSel || !unitId) return;
            typeSel.innerHTML = '<option value="">Memuat...</option>';
            fetch(`/school-units/${unitId}/employee-types`).then(r => r.json()).then(data => {
                typeSel.innerHTML = data.map(t => `<option value="${t.code}" ${preferred === t.code ? 'selected' : ''}>${t.name}</option>`).join('');
            });
        };

        window.refreshMobileMutateShifts = function(unitId) {
            const sel = document.getElementById('m_mutate_shift');
            if (!sel) return;
            const uName = String((window.mobileUnitNames && window.mobileUnitNames[String(unitId)]) || '').toUpperCase();
            const sorted = [...(window.mobileMutateShifts || [])].sort((a, b) => {
                const aHit = uName && String(a.name).toUpperCase().includes(uName) ? 0 : 1;
                const bHit = uName && String(b.name).toUpperCase().includes(uName) ? 0 : 1;
                return aHit - bHit;
            });
            sel.innerHTML = '<option value="">Atur Nanti</option>' + sorted.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        };

        window.initMobileMutateModal = function(emp) {
            const unitSel = document.getElementById('m_mutate_to_unit');
            const posInput = document.getElementById('m_mutate_position');
            if (!unitSel || !emp) return;
            let firstAvail = '';
            Array.from(unitSel.options).forEach(opt => {
                if (!opt.value) return;
                const isOrigin = String(opt.value) === String(emp.unit_id);
                opt.hidden = isOrigin;
                opt.disabled = isOrigin;
                if (!isOrigin && !firstAvail) firstAvail = opt.value;
            });
            unitSel.value = firstAvail;
            if (posInput) posInput.value = emp.position || '';
            window.loadMobileMutateTypes(firstAvail, emp.employee_type_code || '');
            window.refreshMobileMutateShifts(firstAvail);
        };
    </script>
</x-mobile-layout>
