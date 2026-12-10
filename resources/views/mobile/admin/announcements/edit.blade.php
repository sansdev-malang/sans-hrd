<x-mobile-layout :title="'Edit Pengumuman'" :subtitle="ucfirst($announcement->category ?? 'Umum')" :backUrl="route('announcements.show', $announcement)" :hideBottomNav="true">
    <div class="p-4">
        @include('mobile.admin.announcements._form', ['announcement' => $announcement, 'units' => $units ?? []])
    </div>
</x-mobile-layout>
