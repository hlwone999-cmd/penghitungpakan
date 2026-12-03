@props(['label', 'value', 'icon' => 'chart', 'color' => 'emerald', 'hint' => null])
@php($bg = ['emerald' => 'bg-emerald-100 text-emerald-700', 'amber' => 'bg-amber-100 text-amber-700', 'violet' => 'bg-violet-100 text-violet-700', 'sky' => 'bg-sky-100 text-sky-700'][$color])
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex items-start justify-between">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</div>
            <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $value }}</div>
            @if($hint)<div class="mt-1 text-xs text-slate-500">{{ $hint }}</div>@endif
        </div>
        <div class="rounded-xl p-2.5 {{ $bg }}"><x-icon :name="$icon" class="h-6 w-6"/></div>
    </div>
</div>
