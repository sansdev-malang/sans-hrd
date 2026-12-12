<x-mobile-layout :title="'API Unit Sekolah'" :subtitle="'Integrasi Unit Yayasan'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        showAdd: false,
        showEdit: false,
        editId: null,
        editName: '',
        editApiUrl: '',
        editApiToken: '',
        editIsActive: true,
        editIsInternal: false,
        openEdit(u) {
            this.editId = u.id;
            this.editName = u.name || '';
            this.editApiUrl = u.api_url || '';
            this.editApiToken = u.api_token || '';
            this.editIsActive = !!u.is_active;
            this.editIsInternal = !!u.is_internal;
            this.showEdit = true;
        }
    }">
        <div class="flex items-center justify-between gap-2">
            <div>
                <p class="text-xs font-extrabold text-slate-900 dark:text-white">{{ count($units) }} Unit Terdaftar</p>
                <p class="text-[11px] text-slate-500">Koneksi database pusat & API unit eksternal</p>
            </div>
            <button type="button" @click="showAdd = true"
                    class="h-10 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center gap-1.5 shadow-xs">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah
            </button>
        </div>

        <div class="space-y-2.5">
            @forelse($units as $unit)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $unit->name }}</h3>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $unit->is_active ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400' }}">
                                    {{ $unit->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            @if($unit->is_internal)
                                <p class="text-[11px] text-indigo-600 dark:text-indigo-400 font-bold mt-1">Unit Internal Yayasan (Database Pusat)</p>
                            @else
                                <p class="text-[11px] font-mono text-slate-500 break-all mt-1">{{ $unit->api_url }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
                        <button type="button" @click="openEdit(@js($unit))"
                                class="h-9 px-3.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center gap-1.5">
                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i> Edit
                        </button>
                        @if(!$unit->is_internal)
                            <form method="POST" action="{{ route('school-units.destroy', $unit->id) }}" onsubmit="return confirm('Hapus unit {{ addslashes($unit->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="h-9 px-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-xs font-bold">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Belum ada unit sekolah terdaftar.
                </div>
            @endforelse
        </div>

        <!-- ADD SHEET -->
        <template x-teleport="body">
            <div x-show="showAdd" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showAdd = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-4 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tambah Unit Sekolah</h3>
                    <form method="POST" action="{{ route('school-units.store') }}" class="space-y-3">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Unit (mis. SD Unit)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <input type="url" name="api_url" required placeholder="Endpoint API URL" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        <input type="text" name="api_token" required placeholder="Token API" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-zinc-200">
                            <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded text-[#009846]">
                            <span>Aktifkan integrasi sekarang</span>
                        </label>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Unit</button>
                    </form>
                </div>
            </div>
        </template>

        <!-- EDIT SHEET -->
        <template x-teleport="body">
            <div x-show="showEdit" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showEdit = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-4 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Edit Unit Sekolah</h3>
                    <form method="POST" :action="`{{ url('school-units') }}/${editId}`" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" x-model="editName" required class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <div x-show="!editIsInternal">
                            <input type="url" name="api_url" x-model="editApiUrl" :required="!editIsInternal" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        </div>
                        <div x-show="!editIsInternal">
                            <input type="text" name="api_token" x-model="editApiToken" :required="!editIsInternal" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-zinc-200">
                            <input type="checkbox" name="is_active" value="1" :checked="editIsActive" class="w-4 h-4 rounded text-[#009846]">
                            <span>Aktifkan integrasi ini</span>
                        </label>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
