@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'size' => 'md'])
@php
$v = [
 'primary' => 'bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm shadow-emerald-600/20',
 'secondary' => 'bg-white text-slate-700 ring-1 ring-inset ring-slate-300 hover:bg-slate-50',
 'danger' => 'bg-red-600 text-white hover:bg-red-700',
 'ghost' => 'text-slate-600 hover:bg-slate-100',
 'amber' => 'bg-amber-400 text-emerald-950 hover:bg-amber-300',
 'violet' => 'bg-violet-600 text-white hover:bg-violet-700',
][$variant];
$s = $size === 'sm' ? 'px-2.5 py-1.5 text-xs' : 'px-4 py-2 text-sm';
$cls = "inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed $v $s";
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<x-icon :name="$icon" class="h-4 w-4"/>@endif{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $cls]) }}>@if($icon)<x-icon :name="$icon" class="h-4 w-4"/>@endif{{ $slot }}</button>
@endif
