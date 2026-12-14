@php
    $isMobile = $isMobile ?? false;
    $isLinked = !empty($employee['is_linked_unit_employee']);
    $empPhotoUrl = $employee['photo_url'] ?? null;
    $empRawName = $employee['raw_name'] ?? ($employee['name'] ?? '');
    $currentTypeCode = old('employee_type_code', $employee['employee_type_code'] ?? ($employee['employee_type']['code'] ?? ''));
    $currentGenderRaw = strtoupper((string) old('gender', $employee['gender'] ?? 'Male'));
    $currentGender = in_array($currentGenderRaw, ['P', 'FEMALE'], true) ? 'Female' : 'Male';
    $currentStatus = old('status', $employee['status'] ?? 'Active');
    $checkedDevices = collect(old('zkteco_device_ids', $mappedDeviceIds ?? []))->map(fn ($v) => (int) $v)->all();

    $flagBool = static function ($key, $default = true) use ($employee) {
        if (old('_redirect_to') !== null) {
            $oldVal = old($key);
            return $oldVal === '1' || $oldVal === 1 || $oldVal === true || $oldVal === 'true';
        }
        $val = $employee[$key] ?? $default;
        if ($val === false || $val === 0 || $val === '0' || $val === 'false') {
            return false;
        }
        return (bool) $val;
    };

    $initMachine = $flagBool('allow_machine_attendance', true);
    $initApp = $flagBool('allow_app_attendance', true);
    $initCheckin = $flagBool('allow_app_checkin', true);
    $initCheckout = $flagBool('allow_app_checkout', true);

    $cardClass = $isMobile
        ? 'bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3'
        : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-xs space-y-4';
    $inputClass = $isMobile
        ? 'w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white focus:border-[#009846] focus:outline-none'
        : 'w-full h-9 px-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-900 dark:text-slate-100 focus:border-indigo-500 focus:outline-none';
    $labelClass = 'block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1';
    $btnPrimaryClass = $isMobile
        ? 'flex-1 h-12 rounded-2xl bg-[#009846] hover:bg-[#007d3a] text-white text-xs font-extrabold shadow-lg shadow-[#009846]/25 flex items-center justify-center gap-2 cursor-pointer transition-all'
        : 'h-10 px-5 rounded-xl bg-slate-900 dark:bg-indigo-600 hover:opacity-90 text-white text-xs font-bold inline-flex items-center justify-center gap-2 cursor-pointer transition-all';
    $btnCancelClass = $isMobile
        ? 'h-12 px-5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-700 dark:text-zinc-300 text-xs font-bold inline-flex items-center justify-center'
        : 'h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 text-xs font-semibold inline-flex items-center justify-center';
@endphp

@if($errors->any())
    <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs space-y-1">
        <p class="font-extrabold">Periksa kembali isian formulir:</p>
        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('employees.update', [$unit->id, $id]) }}" enctype="multipart/form-data" class="space-y-4 text-xs">
    @csrf
    @method('PUT')
    <input type="hidden" name="_redirect_to" value="employees.index">

    <!-- Header Profil -->
    <section class="{{ $cardClass }}">
        <div class="flex items-center gap-3.5">
            @if($empPhotoUrl)
                <img src="{{ $empPhotoUrl }}" alt="{{ $empRawName }}" data-photo-popup data-photo-name="{{ $empRawName }}" title="Klik untuk perbesar foto" class="w-14 h-14 rounded-2xl object-cover border border-slate-200 dark:border-zinc-700 shrink-0 cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all">
            @else
                <div class="w-14 h-14 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-base flex items-center justify-center shrink-0 uppercase">
                    {{ strtoupper(substr($empRawName ?: 'PG', 0, 2)) }}
                </div>
            @endif
            <div class="min-w-0">
                <span class="inline-block px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold uppercase">
                    {{ $unit->name }}
                </span>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate mt-1">{{ $employee['name'] ?? $empRawName }}</h2>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $employee['position'] ?? ($employee['employee_type']['name'] ?? '-') }}</p>
            </div>
        </div>

        @if($isLinked)
            <div class="p-3 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-900 text-[11px] text-indigo-800 dark:text-indigo-200 leading-relaxed">
                <strong>Pegawai Tautan Unit ({{ $employee['linked_unit_name'] ?? 'Unit Asal' }}):</strong>
                Biodata induk, mesin fingerprint, dan jadwal shift mengikuti unit asal agar tidak ganda. Perubahan di sini memperbarui jabatan/catatan di unit {{ $unit->name }} dan izin metode absensi.
            </div>
        @endif
    </section>

    @if(!$isLinked)
        <!-- Identitas Utama -->
        <section class="{{ $cardClass }}">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-100 dark:border-zinc-800">Identitas Utama</h3>

            <div class="grid grid-cols-1 {{ $isMobile ? '' : 'md:grid-cols-2' }} gap-3">
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="{{ $labelClass }}">Gelar Depan</label>
                        <input type="text" name="front_title" value="{{ old('front_title', $employee['front_title'] ?? '') }}" placeholder="Dr., Ir." class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Gelar Belakang</label>
                        <input type="text" name="back_title" value="{{ old('back_title', $employee['back_title'] ?? '') }}" placeholder="S.Pd., M.Kom." class="{{ $inputClass }}">
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required value="{{ old('name', $empRawName) }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label class="{{ $labelClass }}">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $employee['email'] ?? '') }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label class="{{ $labelClass }}">Tipe Pegawai <span class="text-rose-500">*</span></label>
                    <select name="employee_type_code" required class="{{ $inputClass }}">
                        @foreach($employeeTypes as $et)
                            <option value="{{ $et['code'] }}" {{ $currentTypeCode === $et['code'] ? 'selected' : '' }}>{{ $et['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="{{ $labelClass }}">No. HP / WA</label>
                    <input type="text" name="phone" value="{{ old('phone', $employee['phone'] ?? '') }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label class="{{ $labelClass }}">Jenis Kelamin <span class="text-rose-500">*</span></label>
                    <select name="gender" required class="{{ $inputClass }}">
                        <option value="Male" {{ $currentGender === 'Male' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Female" {{ $currentGender === 'Female' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Tempat Lahir</label>
                    <input type="text" name="birth_place" value="{{ old('birth_place', $employee['birth_place'] ?? '') }}" class="{{ $inputClass }}">
                </div>

                <div>
                    <label class="{{ $labelClass }}">Tanggal Lahir</label>
                    <input type="date" name="birth_date" value="{{ old('birth_date', $employee['birth_date'] ?? '') }}" class="{{ $inputClass }}">
                </div>

                <div class="{{ $isMobile ? '' : 'md:col-span-2' }}">
                    <label class="{{ $labelClass }}">Alamat</label>
                    <input type="text" name="address" value="{{ old('address', $employee['address'] ?? '') }}" class="{{ $inputClass }}">
                </div>
            </div>
        </section>

        <!-- Kepegawaian & Pendidikan -->
        <section class="{{ $cardClass }}">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-100 dark:border-zinc-800">Kepegawaian &amp; Identitas</h3>

            <div class="grid grid-cols-1 {{ $isMobile ? 'sm:grid-cols-2' : 'md:grid-cols-2' }} gap-3">
                <div>
                    <label class="{{ $labelClass }}">Jabatan Utama</label>
                    <input type="text" name="position" value="{{ old('position', $employee['position'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Jabatan Tambahan</label>
                    <input type="text" name="additional_position" value="{{ old('additional_position', $employee['additional_position'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Status Kepegawaian</label>
                    <input type="text" name="employment_status" value="{{ old('employment_status', $employee['employment_status'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Status Keaktifan <span class="text-rose-500">*</span></label>
                    <select name="status" required class="{{ $inputClass }}">
                        <option value="Active" {{ $currentStatus === 'Active' ? 'selected' : '' }}>Aktif</option>
                        <option value="Leave" {{ $currentStatus === 'Leave' ? 'selected' : '' }}>Cuti</option>
                        <option value="Inactive" {{ $currentStatus === 'Inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $labelClass }}">NIK</label>
                    <input type="text" name="nik" value="{{ old('nik', $employee['nik'] ?? '') }}" class="{{ $inputClass }} font-mono">
                </div>
                <div>
                    <label class="{{ $labelClass }}">NIY</label>
                    <input type="text" name="niy" value="{{ old('niy', $employee['niy'] ?? '') }}" class="{{ $inputClass }} font-mono">
                </div>
                <div>
                    <label class="{{ $labelClass }}">NUPTK</label>
                    <input type="text" name="nuptk" value="{{ old('nuptk', $employee['nuptk'] ?? '') }}" class="{{ $inputClass }} font-mono">
                </div>
                <div>
                    <label class="{{ $labelClass }}">No. UKG</label>
                    <input type="text" name="no_ukg" value="{{ old('no_ukg', $employee['no_ukg'] ?? '') }}" class="{{ $inputClass }} font-mono">
                </div>
                <div>
                    <label class="{{ $labelClass }}">NRG</label>
                    <input type="text" name="nrg" value="{{ old('nrg', $employee['nrg'] ?? '') }}" class="{{ $inputClass }} font-mono">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Pangkat / Golongan</label>
                    <input type="text" name="pangkat_golongan" value="{{ old('pangkat_golongan', $employee['pangkat_golongan'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Pendidikan Terakhir</label>
                    <input type="text" name="last_education" value="{{ old('last_education', $employee['last_education'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Jurusan</label>
                    <input type="text" name="major" value="{{ old('major', $employee['major'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Tanggal Mulai Tugas</label>
                    <input type="date" name="task_start_date" value="{{ old('task_start_date', $employee['task_start_date'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Tanggal Diangkat</label>
                    <input type="date" name="appointment_date" value="{{ old('appointment_date', $employee['appointment_date'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Nomor SK Terakhir</label>
                    <input type="text" name="last_sk_number" value="{{ old('last_sk_number', $employee['last_sk_number'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Tanggal SK Terakhir</label>
                    <input type="date" name="last_sk_date" value="{{ old('last_sk_date', $employee['last_sk_date'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Masa Kerja Golongan</label>
                    <input type="text" name="work_period" value="{{ old('work_period', $employee['work_period'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Foto Profil (Opsional)</label>
                    <input type="file" name="photo" accept="image/*" class="{{ $inputClass }} py-2">
                </div>
            </div>
        </section>
    @else
        <!-- Linked Unit Editable Fields -->
        <section class="{{ $cardClass }}">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-100 dark:border-zinc-800">Jabatan &amp; Status di {{ $unit->name }}</h3>
            <div class="grid grid-cols-1 {{ $isMobile ? '' : 'md:grid-cols-2' }} gap-3">
                <div>
                    <label class="{{ $labelClass }}">Jabatan Utama</label>
                    <input type="text" name="position" value="{{ old('position', $employee['position'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Jabatan Tambahan</label>
                    <input type="text" name="additional_position" value="{{ old('additional_position', $employee['additional_position'] ?? '') }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Status Keaktifan <span class="text-rose-500">*</span></label>
                    <select name="status" required class="{{ $inputClass }}">
                        <option value="Active" {{ $currentStatus === 'Active' ? 'selected' : '' }}>Aktif</option>
                        <option value="Leave" {{ $currentStatus === 'Leave' ? 'selected' : '' }}>Cuti</option>
                        <option value="Inactive" {{ $currentStatus === 'Inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $labelClass }}">Catatan</label>
                    <input type="text" name="notes" value="{{ old('notes', $employee['notes'] ?? '') }}" class="{{ $inputClass }}">
                </div>
            </div>
        </section>
    @endif

    @if(auth()->user()?->isSuperAdmin())
        <!-- Izin Metode Absensi & Mesin ZKTeco -->
        <section class="{{ $cardClass }}"
                 x-data="{
                     allowMachine: {{ $initMachine ? 'true' : 'false' }},
                     allowApp: {{ $initApp ? 'true' : 'false' }},
                     allowCheckin: {{ $initCheckin ? 'true' : 'false' }},
                     allowCheckout: {{ $initCheckout ? 'true' : 'false' }}
                 }">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 pb-1 border-b border-slate-100 dark:border-zinc-800">Izin Metode Absensi &amp; ZKTeco</h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition-colors"
                       :class="allowMachine ? 'border-[#009846] bg-emerald-50/60 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950'">
                    <input type="hidden" name="allow_machine_attendance" value="0">
                    <input type="checkbox" name="allow_machine_attendance" value="1" x-model="allowMachine" class="mt-0.5 rounded border-slate-300 text-[#009846] focus:ring-[#009846]">
                    <div>
                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-100">Mesin Absensi (ZKTeco)</span>
                        <span class="block text-[10px] text-slate-500 dark:text-zinc-400">Tap wajah / sidik jari pada mesin fisik.</span>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition-colors"
                       :class="allowApp ? 'border-[#009846] bg-emerald-50/60 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950'">
                    <input type="hidden" name="allow_app_attendance" value="0">
                    <input type="checkbox" name="allow_app_attendance" value="1" x-model="allowApp"
                           @change="if (allowApp && !allowCheckin && !allowCheckout) { allowCheckin = true; allowCheckout = true; }"
                           class="mt-0.5 rounded border-slate-300 text-[#009846] focus:ring-[#009846]">
                    <div>
                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-100">Aplikasi (Portal Absensi)</span>
                        <span class="block text-[10px] text-slate-500 dark:text-zinc-400">Check-In / Check-Out melalui portal.</span>
                    </div>
                </label>
            </div>

            <div x-show="allowApp" x-transition class="pt-2 border-t border-slate-100 dark:border-zinc-800 space-y-2">
                <label class="block text-[10px] font-bold uppercase text-[#009846] dark:text-emerald-400">Hak Tombol Absensi Aplikasi</label>
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 cursor-pointer">
                        <input type="hidden" name="allow_app_checkin" value="0">
                        <input type="checkbox" name="allow_app_checkin" value="1" x-model="allowCheckin" class="rounded border-slate-300 text-[#009846]">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Check-In</span>
                    </label>
                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 cursor-pointer">
                        <input type="hidden" name="allow_app_checkout" value="0">
                        <input type="checkbox" name="allow_app_checkout" value="1" x-model="allowCheckout" class="rounded border-slate-300 text-[#009846]">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Check-Out</span>
                    </label>
                </div>
            </div>

            @if(!$isLinked)
                <div x-show="allowMachine" x-transition class="space-y-3 pt-2 border-t border-slate-100 dark:border-zinc-800">
                    <div>
                        <label class="{{ $labelClass }}">ID ZKTeco / PIN Fingerprint</label>
                        <div class="flex items-center gap-2">
                            <input type="text" id="standalone_edit_zkteco_uid" name="zkteco_uid" value="{{ old('zkteco_uid', $employee['zkteco_uid'] ?? '') }}" class="{{ $inputClass }} font-mono flex-1">
                            <button type="button"
                                    onclick="fetch('/employees/generate-uid/{{ $unit->id }}').then(r => r.json()).then(d => { if (d.next_uid) document.getElementById('standalone_edit_zkteco_uid').value = d.next_uid; })"
                                    class="{{ $isMobile ? 'h-11 rounded-2xl' : 'h-9 rounded-lg' }} px-3 bg-slate-900 dark:bg-zinc-100 text-white dark:text-slate-900 text-[11px] font-bold whitespace-nowrap cursor-pointer">
                                Buat PIN
                            </button>
                        </div>
                    </div>

                    @if($devices->isNotEmpty())
                        <div>
                            <label class="{{ $labelClass }}">Sinkronisasi Mesin ZKTeco</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($devices as $dev)
                                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950 cursor-pointer">
                                        <input type="checkbox" name="zkteco_device_ids[]" value="{{ $dev->id }}"
                                               {{ in_array((int) $dev->id, $checkedDevices, true) ? 'checked' : '' }}
                                               class="rounded border-slate-300 text-[#009846]">
                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-200 truncate">
                                            {{ $dev->name }} <span class="text-slate-400">({{ $dev->sn }})</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    <div class="flex items-center gap-2.5 pt-1">
        <a href="{{ route('employees.index') }}" class="{{ $btnCancelClass }}">Batal</a>
        <button type="submit" class="{{ $btnPrimaryClass }}">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan Perubahan</span>
        </button>
    </div>
</form>
