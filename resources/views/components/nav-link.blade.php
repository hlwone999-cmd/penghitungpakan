@props(['active' => false, 'icon' => null])
<a {{ $attributes->merge(['class' => 'group flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition '.($active ? 'bg-white/15 text-white shadow-inner' : 'text-emerald-100/80 hover:bg-white/10 hover:text-white')]) }}>
    @if($icon)<x-icon :name="$icon" class="h-[18px] w-[18px] {{ $active ? 'text-amber-300' : 'text-emerald-300/70 group-hover:text-emerald-200' }}"/>@endif
    <span>{{ $slot }}</span>
</a>
