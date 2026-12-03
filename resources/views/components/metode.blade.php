@props(['metode'])
@if($metode === 'LP')
    <x-badge color="violet">LP</x-badge>
@else
    <x-badge color="amber">Trial</x-badge>
@endif
