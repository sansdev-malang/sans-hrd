<x-mobile-layout :title="'Edit Data Pegawai'" :subtitle="$employee['name'] ?? 'Edit Pegawai'" :backUrl="route('employees.index')">
    <div class="p-4 pb-8">
        @include('employees.partials.edit-form', ['isMobile' => true])
    </div>
</x-mobile-layout>
