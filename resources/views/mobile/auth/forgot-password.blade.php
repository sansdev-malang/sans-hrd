@extends('mobile.auth._layout', ['pageTitle' => 'Lupa Password'])

@section('content')
    <div>
        <h2 class="text-base font-extrabold text-slate-900 dark:text-white leading-tight">Lupa Password</h2>
        <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 leading-relaxed">Masukkan email Anda dan kami akan mengirimkan tautan untuk mengatur ulang password.</p>
    </div>

    @if (session('status'))
        <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-3.5" onsubmit="handleMobileForgot(this)">
        @csrf

        <div class="space-y-1">
            <label for="mobile_forgot_email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Email</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <i data-lucide="mail" class="w-4 h-4"></i>
                </span>
                <input id="mobile_forgot_email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="email@sekolahanaksaleh.sch.id"
                       class="w-full h-11 pl-10 pr-4 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15 outline-none text-slate-900 dark:text-white @error('email') border-rose-500 @enderror">
            </div>
            @error('email')
                <p class="text-[11px] font-bold text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" id="m-forgot-btn"
                class="w-full h-11 rounded-2xl bg-[#009846] hover:bg-[#007d3a] active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25 transition-all flex items-center justify-center gap-2">
            <span id="m-forgot-spin" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <span id="m-forgot-label">Kirim Tautan Reset Password</span>
        </button>

        <div class="text-center pt-0.5">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#009846] dark:text-emerald-400">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kembali ke Halaman Login</span>
            </a>
        </div>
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
    function handleMobileForgot(form) {
        const btn = document.getElementById('m-forgot-btn');
        const spin = document.getElementById('m-forgot-spin');
        const lbl = document.getElementById('m-forgot-label');
        if (btn) { btn.disabled = true; btn.classList.add('opacity-80'); }
        spin?.classList.remove('hidden');
        if (lbl) lbl.textContent = 'Mengirim Tautan...';
    }
</script>
@endpush
