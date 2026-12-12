@extends('mobile.auth._layout', ['pageTitle' => 'Masuk'])

@section('content')
    <div class="pb-0.5">
        <div class="inline-block">
            <h2 class="saans-title-gradient text-base sm:text-lg font-extrabold tracking-tight leading-tight">Masuk ke Aplikasi</h2>
            <div class="saans-title-underline"></div>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1.5">Gunakan akun HRD atau Pimpinan Anda.</p>
    </div>

    @if (session('status'))
        <div class="p-2.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-3.5 pt-1" onsubmit="handleMobileLogin(this)">
        @csrf

        <div>
            <div class="saans-float-group">
                <input id="mobile_email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                       placeholder=" "
                       class="saans-float-input @error('email') has-error @enderror">
                <span class="saans-float-icon">
                    <i data-lucide="mail" class="w-4 h-4"></i>
                </span>
                <label for="mobile_email" class="saans-float-label">Email</label>
            </div>
            @error('email')
                <p class="text-[11px] font-bold text-rose-500 mt-1 px-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="saans-float-group">
                <input id="mobile_password" type="password" name="password" required autocomplete="current-password"
                       placeholder=" "
                       style="padding-right: 2.85rem;"
                       class="saans-float-input @error('password') has-error @enderror">
                <span class="saans-float-icon">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                </span>
                <label for="mobile_password" class="saans-float-label">Password</label>
                <button type="button" onclick="toggleMobilePass('mobile_password', 'm-eye-open', 'm-eye-closed')"
                        style="z-index: 3;"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-zinc-200">
                    <i id="m-eye-open" data-lucide="eye" class="w-4 h-4"></i>
                    <i id="m-eye-closed" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                </button>
            </div>
            @error('password')
                <p class="text-[11px] font-bold text-rose-500 mt-1 px-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between gap-2 py-0.5">
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#009846] focus:ring-[#009846]">
                <span class="text-xs font-medium text-slate-600 dark:text-zinc-400">Tetap masuk di perangkat ini</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-xs font-bold text-[#009846] dark:text-emerald-400 shrink-0">Lupa?</a>
            @endif
        </div>

        <button type="submit" id="m-login-btn"
                style="background: linear-gradient(135deg, #009846 0%, #059669 55%, #0d9488 100%);"
                class="w-full h-11 rounded-2xl hover:opacity-95 active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25 transition-all flex items-center justify-center gap-2">
            <span id="m-login-spin" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span id="m-login-label">Masuk Sekarang</span>
        </button>
    </form>

    <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-[11px] text-slate-400">
        <span>SAANS Mobile HRIS</span>
        <a href="{{ route('ui-mode.switch', 'desktop') }}" class="font-bold text-slate-600 dark:text-zinc-300 underline">
            Mode Desktop
        </a>
    </div>
@endsection

@section('after_card')
    @include('partials.mobile-pwa-card', ['compact' => true, 'pwaFallbackName' => 'SANS HRD'])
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
    function handleMobileLogin(form) {
        const btn = document.getElementById('m-login-btn');
        const spin = document.getElementById('m-login-spin');
        const lbl = document.getElementById('m-login-label');
        if (btn) { btn.disabled = true; btn.classList.add('opacity-80'); }
        spin?.classList.remove('hidden');
        if (lbl) lbl.textContent = 'Memproses...';
    }
</script>
@endpush
