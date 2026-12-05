<x-mobile-layout :title="'Mesin ZKTeco'" :subtitle="'Perangkat Fingerprint & Face'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        showAdd: false,
        showEdit: false,
        editDevice: {}
    }">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ count($devices) }} Mesin Terdaftar</p>
                <p class="text-[11px] text-slate-500">Status koneksi ADMS & IP lokal</p>
            </div>
            <button type="button" @click="showAdd = true"
                    class="h-10 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5">
                <i data-lucide="plus" class="w-4 h-4"></i> Mesin Baru
            </button>
        </div>

        <div class="space-y-2.5">
            @forelse($devices as $device)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full {{ $device->is_online ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $device->name }}</h3>
                            </div>
                            <p class="text-[11px] font-mono text-slate-500 mt-1">
                                SN: {{ $device->sn ?? '-' }} • {{ $device->ip_address }}:{{ $device->port }}
                            </p>
                            <p class="text-[11px] text-slate-400 mt-0.5">
                                {{ $device->model_name }} • {{ $device->location ?? 'Lokasi belum diatur' }}
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase shrink-0 {{ $device->is_online ? 'bg-emerald-50 text-[#009846]' : 'bg-rose-50 text-rose-600' }}">
                            {{ $device->is_online ? 'Online' : 'Offline' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-[10px] text-slate-400">
                        <span>Interval: {{ $device->sync_interval }} menit</span>
                        <span>Sync: {{ $device->last_sync_at ? \Carbon\Carbon::parse($device->last_sync_at)->diffForHumans() : 'Belum pernah' }}</span>
                    </div>

                    <div class="grid grid-cols-4 gap-1.5 pt-2 border-t border-slate-100 dark:border-zinc-800">
                        <form method="POST" action="{{ route('zkteco-devices.pull', $device->id) }}">
                            @csrf
                            <button type="submit" class="w-full h-9 rounded-xl bg-emerald-50 text-[#009846] text-[10px] font-extrabold flex items-center justify-center gap-1">
                                <i data-lucide="download-cloud" class="w-3.5 h-3.5"></i> Tarik
                            </button>
                        </form>
                        <form method="POST" action="{{ route('zkteco-devices.force-adms', $device->id) }}" onsubmit="return confirm('Paksa ADMS mengirim ulang seluruh log?')">
                            @csrf
                            <button type="submit" class="w-full h-9 rounded-xl bg-sky-50 text-sky-700 text-[10px] font-extrabold flex items-center justify-center gap-1">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> ADMS
                            </button>
                        </form>
                        <button type="button" @click="editDevice = @js($device); showEdit = true"
                                class="w-full h-9 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-[10px] font-extrabold flex items-center justify-center gap-1">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i> Edit
                        </button>
                        <form method="POST" action="{{ route('zkteco-devices.destroy', $device->id) }}" onsubmit="return confirm('Hapus perangkat {{ addslashes($device->name) }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full h-9 rounded-xl bg-rose-50 text-rose-600 text-[10px] font-extrabold flex items-center justify-center gap-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Belum ada perangkat ZKTeco terdaftar.
                </div>
            @endforelse
        </div>

        <!-- ADD DEVICE SHEET -->
        <template x-teleport="body">
            <div x-show="showAdd" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showAdd = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-3 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Daftarkan Perangkat Baru</h3>
                    <form method="POST" action="{{ route('zkteco-devices.store') }}" class="space-y-3">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Perangkat" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <input type="text" name="sn" placeholder="Serial Number (ADMS)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="ip_address" required placeholder="192.168.1.201" class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                            <input type="number" name="port" required value="4370" class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="model_name" required class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                                <option value="ZKTeco K40">ZKTeco K40</option>
                                <option value="ZKTeco iFace">ZKTeco iFace</option>
                                <option value="ZKTeco LX50">ZKTeco LX50</option>
                            </select>
                            <input type="text" name="location" placeholder="Lokasi" class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        </div>
                        <input type="number" name="sync_interval" required value="5" min="1" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Perangkat</button>
                    </form>
                </div>
            </div>
        </template>

        <!-- EDIT DEVICE SHEET -->
        <template x-teleport="body">
            <div x-show="showEdit" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showEdit = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-3 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Edit Perangkat</h3>
                    <form method="POST" :action="`{{ url('zkteco-devices') }}/${editDevice.id}`" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" x-model="editDevice.name" required class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <input type="text" name="sn" x-model="editDevice.sn" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="ip_address" x-model="editDevice.ip_address" required class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                            <input type="number" name="port" x-model="editDevice.port" required class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="model_name" x-model="editDevice.model_name" required class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                            <input type="text" name="location" x-model="editDevice.location" placeholder="Lokasi" class="h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        </div>
                        <input type="number" name="sync_interval" x-model="editDevice.sync_interval" required min="1" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
