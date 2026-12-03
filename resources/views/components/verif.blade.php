@props(['ok' => false])
@if($ok)
    <x-badge color="green" title="Data telah dicocokkan dengan sumber referensi">✓ Terverifikasi</x-badge>
@else
    <x-badge color="amber" title="Data belum dicocokkan dengan sumber — jangan dijadikan acuan utama">⚠ Belum diverifikasi</x-badge>
@endif
