@extends('mobile.auth._layout', ['pageTitle' => 'Reset Password'])

@section('content')
    <div class="pb-0.5">
        <div class="inline-block">
            <h2 class="saans-title-gradient text-base sm:text-lg font-extrabold tracking-tight leading-tight">Reset Password</h2>
            <div class="saans-title-underline"></div>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1.5">Silakan masukkan password baru untuk akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-3.5 pt-1" onsubmit="handleMobileReset(this)">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <div class="saans-float-group">
                <input id="mobile_reset_email" type="email" name="email" value="{{ old('email', $request->email) }}" required readonly autocomplete="username"
                       placeholder=" "
                       class="saans-float-input @error('email') has-error @enderror">
                <span class="saans-float-icon">
                    <i data-lucide="mail" class="w-4 h-4"></i>
                </span>
                <label for="mobile_reset_email" class="saans-float-label">Email</label>
            </div>
            @error('email')
                <p class="text-[11px] font-bold text-rose-500 mt-1 px-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="saans-float-group">
                <input id="mobile_reset_password" type="password" name="password" required autocomplete="new-password"
                       placeholder=" "
                       style="padding-right: 2.85rem;"
                       class="saans-float-input @error('password') has-error @enderror">
                <span class="saans-float-icon">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                </span>
                <label for="mobile_reset_password" class="saans-float-label">Password Baru</label>
                <button type="button" onclick="toggleMobilePass('mobile_reset_password', 'mr-eye-1-open', 'mr-eye-1-closed')"
                        style="z-index: 3;"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200">
                    <i id="mr-eye-1-open" data-lucide="eye" class="w-4 h-4"></i>
                    <i id="mr-eye-1-closed" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                </button>
            </div>
            @error('password')
                <p class="text-[11px] font-bold text-rose-500 mt-1 px-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="saans-float-group">
                <input id="mobile_reset_password_confirm" type="password" name="password_confirmation" required autocomplete="new-password"
                       placeholder=" "
                       style="padding-right: 2.85rem;"
                       class="saans-float-input">
                <span class="saans-float-icon">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                </span>
                <label for="mobile_reset_password_confirm" class="saans-float-label">Konfirmasi Password</label>
                <button type="button" onclick="toggleMobilePass('mobile_reset_password_confirm', 'mr-eye-2-open', 'mr-eye-2-closed')"
                        style="z-index: 3;"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200">
                    <i id="mr-eye-2-open" data-lucide="eye" class="w-4 h-4"></i>
                    <i id="mr-eye-2-closed" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                </button>
            </div>
        </div>

        <button type="submit" id="m-reset-btn"
                style="background: linear-gradient(135deg, #009846 0%, #059669 55%, #0d9488 100%);"
                class="w-full h-11 rounded-2xl hover:opacity-95 active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25 transition-all flex items-center justify-center gap-2">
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
