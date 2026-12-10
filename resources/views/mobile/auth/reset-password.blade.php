@extends('mobile.auth._layout', ['pageTitle' => 'Reset Password'])

@section('content')
    <div>
        <h2 class="text-base font-extrabold text-slate-900 dark:text-white leading-tight">Reset Password</h2>
        <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">Silakan masukkan password baru untuk akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-3" onsubmit="handleMobileReset(this)">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="space-y-1">
            <label for="mobile_reset_email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Email</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <i data-lucide="mail" class="w-4 h-4"></i>
                </span>
                <input id="mobile_reset_email" type="email" name="email" value="{{ old('email', $request->email) }}" required readonly autocomplete="username"
                       class="w-full h-11 pl-10 pr-4 rounded-2xl bg-slate-100 dark:bg-zinc-950/70 border border-slate-200 dark:border-zinc-800 outline-none text-slate-500 dark:text-zinc-400 cursor-not-allowed">
            </div>
            @error('email')
                <p class="text-[11px] font-bold text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <label for="mobile_reset_password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Password Baru</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                </span>
                <input id="mobile_reset_password" type="password" name="password" required autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       class="w-full h-11 pl-10 pr-12 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15 outline-none text-slate-900 dark:text-white @error('password') border-rose-500 @enderror">
                <button type="button" onclick="toggleMobilePass('mobile_reset_password', 'mr-eye-1-open', 'mr-eye-1-closed')" class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400">
                    <i id="mr-eye-1-open" data-lucide="eye" class="w-4 h-4"></i>
                    <i id="mr-eye-1-closed" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                </button>
            </div>
            @error('password')
                <p class="text-[11px] font-bold text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-1">
            <label for="mobile_reset_password_confirm" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Konfirmasi Password</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                </span>
                <input id="mobile_reset_password_confirm" type="password" name="password_confirmation" required autocomplete="new-password"
                       placeholder="Ulangi password baru"
                       class="w-full h-11 pl-10 pr-12 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15 outline-none text-slate-900 dark:text-white">
                <button type="button" onclick="toggleMobilePass('mobile_reset_password_confirm', 'mr-eye-2-open', 'mr-eye-2-closed')" class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400">
                    <i id="mr-eye-2-open" data-lucide="eye" class="w-4 h-4"></i>
                    <i id="mr-eye-2-closed" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                </button>
            </div>
        </div>

        <button type="submit" id="m-reset-btn"
                class="w-full h-11 rounded-2xl bg-[#009846] hover:bg-[#007d3a] active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25 transition-all flex items-center justify-center gap-2">
            <span id="m-reset-spin" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span id="m-reset-label">Simpan Password Baru</span>
        </button>
    </form>

    <div class="pt-2.5 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-[11px] text-slate-400">
        <span>SAANS Mobile HRIS</span>
        <a href="{{ route('ui-mode.switch', 'desktop') }}" class="font-bold text-slate-600 dark:text-zinc-300 underline">
            Mode Desktop
        </a>
    </div>
@endsection

@push('scripts')
<script>
    function toggleMobilePass(inputId, openId, closedId) {
        const i = document.getElementById(inputId);
        const o = document.getElementById(openId);
        const c = document.getElementById(closedId);
        if (!i) return;
        const show = i.type === 'password';
        i.type = show ? 'text' : 'password';
        o?.classList.toggle('hidden', show);
        c?.classList.toggle('hidden', !show);
    }
    function handleMobileReset(form) {
        const btn = document.getElementById('m-reset-btn');
        const spin = document.getElementById('m-reset-spin');
        const lbl = document.getElementById('m-reset-label');
        if (btn) { btn.disabled = true; btn.classList.add('opacity-80'); }
        spin?.classList.remove('hidden');
        if (lbl) lbl.textContent = 'Menyimpan...';
    }
</script>
@endpush
