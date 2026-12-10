<x-mobile-layout :title="'Buat Pengumuman'" :subtitle="'Informasi Terpusat'" :backUrl="route('announcements.index')" :hideBottomNav="true">
    <div class="p-4">
        @include('mobile.admin.announcements._form', ['units' => $units ?? []])
    </div>
</x-mobile-layout>
