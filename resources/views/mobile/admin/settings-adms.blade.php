<x-mobile-layout :title="'Konfigurasi ADMS'" :subtitle="'Push Protocol Mesin Absen'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4">
        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-2">
            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Endpoint URL Mesin</p>
            <code class="block text-xs font-mono text-[#009846] bg-emerald-50 dark:bg-emerald-950/40 rounded-2xl p-3 break-all">
                {{ url('/iclock/cdata') }}
            </code>
        </div>

        <form method="POST" action="{{ route('settings.update-adms') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-4">
            @csrf
            @method('PUT')

            <label class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-extrabold text-slate-900 dark:text-white">Aktifkan ADMS Listener</p>
                    <p class="text-[11px] text-slate-500">Terima push log otomatis dari mesin fingerprint</p>
                </div>
                <input type="checkbox" name="adms_enabled" value="1" {{ setting('adms_enabled', '1') === '1' ? 'checked' : '' }}
                       class="w-5 h-5 rounded text-[#009846]">
            </label>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Token Keamanan ADMS (Opsional)</label>
                <input type="text" name="adms_auth_token" value="{{ old('adms_auth_token', setting('adms_auth_token', '')) }}" placeholder="Kosongkan untuk tanpa token"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
            </div>

            <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold">
                Simpan Konfigurasi ADMS
            </button>
        </form>
    </div>
</x-mobile-layout>
