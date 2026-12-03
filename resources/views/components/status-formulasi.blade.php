@props(['status'])
@php($m = ['optimal' => ['green', 'Optimal'], 'feasible' => ['blue', 'Layak'], 'infeasible' => ['red', 'Tidak layak']][$status] ?? ['slate', $status])
<x-badge :color="$m[0]">{{ $m[1] }}</x-badge>
