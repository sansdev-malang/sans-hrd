<x-mobile-layout :title="'Manajemen User'" :subtitle="'Akun & Hak Akses'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        q: '',
        showAdd: false,
        showEdit: false,
        selectedRole: '',
        editUser: {}
    }">
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" x-model="q" placeholder="Cari nama atau email..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="button" @click="showAdd = true"
                    class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shrink-0">
                + User
            </button>
        </div>

        <div class="space-y-2.5">
            @forelse($users as $user)
                @php
                    $roleBadge = match($user->role) {
                        'super_admin' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300',
                        'hrd' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                        'pimpinan' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300',
                        default => 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'
                    };
                @endphp
                <div x-show="!q || '{{ strtolower(addslashes($user->name . ' ' . $user->email . ' ' . $user->role)) }}'.includes(q.toLowerCase())"
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 font-extrabold text-xs flex items-center justify-center uppercase shrink-0">
                                {{ substr($user->name, 0, 2) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $user->name }}</h3>
                                <p class="text-[11px] font-mono text-slate-500 truncate">{{ $user->email }}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-extrabold uppercase shrink-0 {{ $roleBadge }}">
                            {{ str_replace('_', ' ', $user->role) }}
                        </span>
                    </div>

                    @if($user->centralEmployee)
                        <p class="text-[11px] text-[#009846] dark:text-emerald-400 font-semibold">Tautan: {{ $user->centralEmployee->full_name }}</p>
                    @elseif($user->linkedSchoolUnit)
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">Unit: {{ $user->linkedSchoolUnit->name }} #{{ $user->linked_employee_id }}</p>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
                        @if((auth()->user()->role === 'super_admin' || session()->has('impersonator_id')) && auth()->id() !== $user->id)
                            <form action="{{ route('impersonate.start', $user->id) }}" method="POST" onsubmit="return confirm('Login sebagai {{ addslashes($user->name) }}?')">
                                @csrf
                                <button type="submit" class="h-9 px-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 text-xs font-extrabold">Login As</button>
                            </form>
                        @endif
                        <button type="button" @click="editUser = @js($user); showEdit = true"
                                class="h-9 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-bold">
                            Edit
                        </button>
                        @if(auth()->id() !== $user->id)
                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus user {{ addslashes($user->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="h-9 px-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 text-xs font-bold">Hapus</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada user ditemukan.
                </div>
            @endforelse
        </div>

        <!-- ADD USER SHEET -->
        <template x-teleport="body">
            <div x-show="showAdd" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showAdd = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-3 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tambah Akun Pengguna</h3>
                    <form action="{{ route('users.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="text" name="name" required placeholder="Nama Lengkap" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <input type="email" name="email" required placeholder="Alamat Email" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        <input type="password" name="password" required placeholder="Password minimal 8 karakter" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <select name="role" x-model="selectedRole" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                            <option value="">-- Pilih Role --</option>
                            <option value="hrd">Staf HRD</option>
                            <option value="super_admin">Super Admin</option>
                            <option value="pimpinan">Pimpinan Yayasan</option>
                            <option value="manajemen">Manajemen Yayasan</option>
                            <option value="kepala_sekolah">Kepala Sekolah</option>
                            <option value="waka">Wakil Kepala Sekolah</option>
                        </select>
                        <div x-show="['pimpinan', 'kepala_sekolah', 'waka', 'manajemen'].includes(selectedRole)">
                            <select name="central_employee_id" data-searchable="true" data-search-placeholder="Ketik nama pegawai..." class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                                <option value="">-- Tautkan Pegawai (Opsional) --</option>
                                @foreach($centralEmployees as $ce)
                                    <option value="{{ $ce->id }}">{{ $ce->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Pengguna</button>
                    </form>
                </div>
            </div>
        </template>

        <!-- EDIT USER SHEET -->
        <template x-teleport="body">
            <div x-show="showEdit" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showEdit = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-3 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Edit Akun Pengguna</h3>
                    <form :action="`{{ url('users') }}/${editUser.id}`" method="POST" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" x-model="editUser.name" required class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <input type="email" name="email" x-model="editUser.email" required class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
                        <input type="password" name="password" placeholder="Password Baru (Opsional)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <select name="role" x-model="editUser.role" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                            <option value="hrd">Staf HRD</option>
                            <option value="super_admin">Super Admin</option>
                            <option value="pimpinan">Pimpinan Yayasan</option>
                            <option value="manajemen">Manajemen Yayasan</option>
                            <option value="kepala_sekolah">Kepala Sekolah</option>
                            <option value="waka">Wakil Kepala Sekolah</option>
                        </select>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
