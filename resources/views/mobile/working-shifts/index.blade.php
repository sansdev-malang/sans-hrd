@php
    $defaultDays = [
        ['name' => 'Minggu', 'start_time' => '', 'end_time' => '', 'is_off' => true],
        ['name' => 'Senin', 'start_time' => '06:45', 'end_time' => '15:30', 'is_off' => false],
        ['name' => 'Selasa', 'start_time' => '06:45', 'end_time' => '15:30', 'is_off' => false],
        ['name' => 'Rabu', 'start_time' => '06:45', 'end_time' => '15:30', 'is_off' => false],
        ['name' => 'Kamis', 'start_time' => '06:45', 'end_time' => '15:30', 'is_off' => false],
        ['name' => 'Jumat', 'start_time' => '06:45', 'end_time' => '15:30', 'is_off' => false],
        ['name' => 'Sabtu', 'start_time' => '', 'end_time' => '', 'is_off' => true],
    ];
    $oldDays = old('days');
    $initDays = $defaultDays;
    if (is_array($oldDays)) {
        foreach ($defaultDays as $idx => $def) {
            if (isset($oldDays[$idx])) {
                $d = $oldDays[$idx];
                $initDays[$idx] = [
                    'name' => $def['name'],
                    'start_time' => $d['start_time'] ?? '',
                    'end_time' => $d['end_time'] ?? '',
                    'is_off' => !empty($d['is_off']) && $d['is_off'] != '0',
                ];
            }
        }
    }
    $hasCreateErr = isset($errors) && $errors->any() && !old('_method');
    $hasEditErr = isset($errors) && $errors->any() && old('_method') === 'PUT';
@endphp

<x-mobile-layout :title="'Shift Kerja'" :subtitle="'Template Jam Kerja'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{
        tab: '{{ request('tab', request('page_inactive') ? 'inactive' : 'active') }}',
        search: '{{ request('search', '') }}',
        modalOpen: {{ ($hasCreateErr || $hasEditErr) ? 'true' : 'false' }},
        editMode: {{ $hasEditErr ? 'true' : 'false' }},
        form: {
            id: {{ old('edit_id') ? (int) old('edit_id') : 'null' }},
            school_unit_id: '{{ old('school_unit_id', (request('unit_id') && request('unit_id') !== 'global' ? request('unit_id') : '')) }}',
            name: @js(old('name', '')),
            code: @js(old('code', '')),
            short_code: @js(old('short_code', '')),
            is_shift: {{ old('is_shift') ? 'true' : 'false' }},
            is_active: {{ old('_token') ? (old('is_active') ? 'true' : 'false') : 'true' }},
            description: @js(old('description', '')),
            days: @js($initDays),
        },
        init() {
            this.$watch('form.name', (val) => {
                if (!this.editMode) {
                    this.form.code = String(val || '')
                        .toLowerCase()
                        .replace(/[^a-z0-9_]/g, '_')
                        .replace(/_+/g, '_')
                        .replace(/^_+|_+$/g, '');
                }
            });
        },
        openCreate() {
            this.editMode = false;
            this.form = {
                id: null,
                school_unit_id: '{{ request('unit_id') && request('unit_id') !== 'global' ? request('unit_id') : '' }}',
                name: '',
                code: '',
                short_code: '',
                is_shift: false,
                is_active: true,
                description: '',
                days: @js($defaultDays),
            };
            this.modalOpen = true;
        },
        openEdit(shift) {
            this.editMode = true;
            const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const builtDays = dayNames.map((n) => ({ name: n, start_time: '', end_time: '', is_off: true }));
            (shift.details || []).forEach((d) => {
                const idx = Number(d.day_of_week);
                if (builtDays[idx]) {
                    builtDays[idx].start_time = d.start_time ? String(d.start_time).substring(0, 5) : '';
                    builtDays[idx].end_time = d.end_time ? String(d.end_time).substring(0, 5) : '';
                    builtDays[idx].is_off = Boolean(d.is_off);
                }
            });
            this.form = {
                id: shift.id,
                school_unit_id: shift.school_unit_id ? String(shift.school_unit_id) : '',
                name: shift.name || '',
                code: shift.code || '',
                short_code: shift.short_code || '',
                is_shift: Boolean(shift.is_shift),
                is_active: Boolean(shift.is_active),
                description: shift.description || '',
                days: builtDays,
            };
            this.modalOpen = true;
        },
        applySeninToWeekdays() {
            const senin = this.form.days[1];
            if (!senin || !senin.start_time || !senin.end_time) return;
            for (let i = 2; i <= 5; i++) {
                if (!this.form.days[i].is_off) {
                    this.form.days[i].start_time = senin.start_time;
                    this.form.days[i].end_time = senin.end_time;
                }
            }
        }
    }">
        <!-- TOP BAR: TABS + TAMBAH + SYNC -->
        <div class="flex items-center justify-between gap-2">
            <div class="grid grid-cols-2 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold flex-1">
                <button type="button" @click="tab = 'active'" :class="tab === 'active' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'" class="h-9 rounded-xl">
                    Aktif ({{ $activeShifts->total() }})
                </button>
                <button type="button" @click="tab = 'inactive'" :class="tab === 'inactive' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'" class="h-9 rounded-xl">
                    Arsip ({{ $inactiveShifts->total() }})
                </button>
            </div>
            <button type="button" @click="openCreate()" class="h-11 px-3.5 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shrink-0 shadow-xs active:scale-95 transition-transform">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah
            </button>
            <a href="{{ route('working-shifts.sync') }}" data-no-loader="true" class="h-11 px-3 rounded-2xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-xs font-extrabold flex items-center justify-center shrink-0" title="Sync ke Unit">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
            </a>
        </div>

        <!-- SEARCH + UNIT CHIPS -->
        <form method="GET" action="{{ route('working-shifts.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" :value="tab">
            @if($unitId)
                <input type="hidden" name="unit_id" value="{{ $unitId }}">
            @endif
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" name="search" x-model="search" placeholder="Cari nama / kode shift..." class="w-full h-10 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>
            <button type="submit" class="h-10 px-4 rounded-2xl bg-slate-900 dark:bg-zinc-100 text-white dark:text-zinc-900 text-xs font-extrabold shrink-0">Cari</button>
        </form>

        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <a href="{{ route('working-shifts.index', array_filter(['search' => request('search')])) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ !$unitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">Semua</a>
            <a href="{{ route('working-shifts.index', array_filter(['unit_id' => 'global', 'search' => request('search')])) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ $unitId === 'global' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">Global</a>
            @foreach($schoolUnits as $su)
                <a href="{{ route('working-shifts.index', array_filter(['unit_id' => $su->id, 'search' => request('search')])) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) $unitId === (string) $su->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">{{ $su->name }}</a>
            @endforeach
        </div>

        <div data-ajax-results class="space-y-3">
            <!-- TAB AKTIF -->
            <div x-show="tab === 'active'" class="space-y-2.5">
                @forelse($activeShifts as $shift)
                    @php $daysShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab']; @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                                        {{ $shift->schoolUnit->name ?? 'Global' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[9px] font-mono font-bold">
                                        {{ $shift->short_code ?: $shift->code }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-300 text-[9px] font-bold">
                                        {{ $shift->is_shift ? 'Shift Bergulir' : 'Non-Shift' }}
                                    </span>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1.5">{{ $shift->name }}</h3>
                                @if($shift->description)
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">{{ $shift->description }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5 text-[10px] font-mono">
                            @foreach($shift->details->sortBy('day_of_week') as $d)
                                @php $dLabel = $daysShort[$d->day_of_week] ?? ('H' . $d->day_of_week); @endphp
                                @if(!$d->is_off)
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 text-slate-700 dark:text-zinc-200">
                                        {{ $dLabel }}: {{ substr($d->start_time, 0, 5) }}–{{ substr($d->end_time, 0, 5) }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-lg bg-rose-50/70 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400">
                                        {{ $dLabel }}: Libur
                                    </span>
                                @endif
                            @endforeach
                        </div>

                        <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center gap-2">
                            <button type="button" @click="openEdit(@js($shift))" class="flex-1 h-8 rounded-xl border border-slate-200 dark:border-zinc-700 text-[11px] font-extrabold text-slate-700 dark:text-zinc-200 flex items-center justify-center gap-1">
                                <i data-lucide="edit" class="w-3.5 h-3.5"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('working-shifts.toggle-active', $shift) }}" class="m-0">
                                @csrf @method('PATCH')
                                <button type="submit" class="h-8 px-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-[11px] font-bold">Arsipkan</button>
                            </form>
                            <form method="POST" action="{{ route('working-shifts.destroy', $shift) }}" class="m-0" onsubmit="return confirm('Hapus template shift {{ addslashes($shift->name) }} secara permanen?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="h-8 px-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-bold flex items-center justify-center" title="Hapus">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                        Belum ada template shift aktif.
                    </div>
                @endforelse
                @if(method_exists($activeShifts, 'links') && $activeShifts->hasPages())
                    <div class="pt-1">{{ $activeShifts->links() }}</div>
                @endif
            </div>

            <!-- TAB ARSIP / NONAKTIF -->
            <div x-show="tab === 'inactive'" x-cloak class="space-y-2.5">
                @forelse($inactiveShifts as $shift)
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 text-[9px] font-extrabold uppercase">
                                        {{ $shift->schoolUnit->name ?? 'Global' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-300 text-[9px] font-bold">Arsip</span>
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-800 dark:text-zinc-100 mt-1">{{ $shift->name }}</h3>
                                <span class="text-[10px] font-mono text-slate-400">{{ $shift->code }}</span>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center gap-2">
                            <button type="button" @click="openEdit(@js($shift))" class="h-8 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 text-[11px] font-extrabold text-slate-700 dark:text-zinc-200 flex items-center gap-1">
                                <i data-lucide="edit" class="w-3.5 h-3.5"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('working-shifts.toggle-active', $shift) }}" class="flex-1 m-0">
                                @csrf @method('PATCH')
                                <button type="submit" class="w-full h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold">Aktifkan Kembali</button>
                            </form>
                            <form method="POST" action="{{ route('working-shifts.destroy', $shift) }}" class="m-0" onsubmit="return confirm('Hapus template shift {{ addslashes($shift->name) }} secara permanen?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="h-8 px-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-bold flex items-center justify-center" title="Hapus">
                                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                        Tidak ada shift kerja nonaktif / arsip.
                    </div>
                @endforelse
                @if(method_exists($inactiveShifts, 'links') && $inactiveShifts->hasPages())
                    <div class="pt-1">{{ $inactiveShifts->links() }}</div>
                @endif
            </div>
        </div>

        <!-- BOTTOM SHEET MODAL: TAMBAH / EDIT SHIFT KERJA -->
        <div x-show="modalOpen" x-cloak style="z-index: 9990;" class="fixed inset-0 z-[9990] bg-black/60 backdrop-blur-xs flex items-end justify-center">
            <div @click.outside="modalOpen = false" class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-slate-100 dark:border-zinc-800 pb-2.5">
                    <h4 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="editMode ? 'Edit Template Shift' : 'Tambah Shift Kerja Baru'"></h4>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 font-bold text-lg px-2">×</button>
                </div>

                @if(isset($errors) && $errors->any())
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                        <div class="font-bold">Gagal menyimpan shift:</div>
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form :action="editMode ? `{{ url('working-shifts') }}/${form.id}` : '{{ route('working-shifts.store') }}'" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <template x-if="editMode">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <input type="hidden" name="edit_id" :value="form.id">

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-zinc-200 mb-1">Nama Shift <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Contoh: GPK SD atau Shift Pagi" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-zinc-200 mb-1">Unit</label>
                            <select name="school_unit_id" x-model="form.school_unit_id" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                                <option value="">Global</option>
                                @foreach($schoolUnits as $su)
                                    <option value="{{ $su->id }}">{{ $su->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-zinc-200 mb-1">Kode Singkat</label>
                            <input type="text" name="short_code" x-model="form.short_code" maxlength="10" placeholder="Cth: GPK" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs font-mono uppercase">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-zinc-200 mb-1">Kode Sistem</label>
                        <input type="text" name="code" x-model="form.code" :readonly="editMode" :class="editMode ? 'opacity-60 bg-slate-100 dark:bg-zinc-800' : 'bg-white dark:bg-zinc-950'" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 text-xs font-mono">
                    </div>

                    <div class="flex items-center gap-5 py-1">
                        <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-zinc-200">
                            <input type="checkbox" name="is_shift" value="1" x-model="form.is_shift" class="w-4 h-4 accent-[#009846] rounded">
                            <span>Shift Bergulir</span>
                        </label>
                        <label class="inline-flex items-center gap-2 font-bold text-[#009846] dark:text-emerald-400">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="w-4 h-4 accent-[#009846] rounded">
                            <span>Aktif</span>
                        </label>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-zinc-200 mb-1">Keterangan (Opsional)</label>
                        <textarea name="description" x-model="form.description" rows="2" placeholder="Catatan singkat..." class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs"></textarea>
                    </div>

                    <div class="space-y-2 pt-1">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold uppercase tracking-wider text-[10px] text-slate-400">Jadwal Hari &amp; Jam Kerja</span>
                            <button type="button" @click="applySeninToWeekdays()" class="text-[11px] font-extrabold text-[#009846] dark:text-emerald-400">+ Samakan Sen–Jum</button>
                        </div>

                        <div class="space-y-1.5 bg-slate-50 dark:bg-zinc-950 rounded-2xl p-2.5 border border-slate-200/70 dark:border-zinc-800">
                            <template x-for="(day, idx) in form.days" :key="idx">
                                <div class="rounded-xl p-2 border border-slate-200/60 dark:border-zinc-800 bg-white dark:bg-zinc-900 space-y-1.5"
                                     :class="day.is_off ? 'opacity-75' : ''">
                                    <div class="flex items-center justify-between">
                                        <span class="font-extrabold text-xs text-slate-800 dark:text-zinc-100" x-text="day.name"></span>
                                        <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">
                                            <input type="hidden" :name="`days[${idx}][is_off]`" value="0">
                                            <input type="checkbox" :name="`days[${idx}][is_off]`" value="1" x-model="day.is_off" class="w-4 h-4 accent-rose-600 rounded">
                                            <span>Libur</span>
                                        </label>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2" x-show="!day.is_off">
                                        <div>
                                            <span class="block text-[10px] text-slate-400 mb-0.5">Masuk</span>
                                            <input type="time" :name="`days[${idx}][start_time]`" x-model="day.start_time" :disabled="day.is_off" class="w-full h-9 px-2 rounded-lg border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs font-mono">
                                        </div>
                                        <div>
                                            <span class="block text-[10px] text-slate-400 mb-0.5">Pulang</span>
                                            <input type="time" :name="`days[${idx}][end_time]`" x-model="day.end_time" :disabled="day.is_off" class="w-full h-9 px-2 rounded-lg border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs font-mono">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2">
                        <button type="button" @click="modalOpen = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-xs font-bold">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold" x-text="editMode ? 'Simpan Perubahan' : 'Buat Shift Kerja'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
