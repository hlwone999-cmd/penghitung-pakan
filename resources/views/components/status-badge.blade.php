@props(['status'])
@php
$map = ['optimal' => ['badge-green', 'Optimal'], 'feasible' => ['badge-green', 'Feasible'], 'infeasible' => ['badge-red', 'Infeasible'], 'unbounded' => ['badge-amber', 'Unbounded'], 'error' => ['badge-red', 'Error']];
[$cls, $label] = $map[$status] ?? ['badge-gray', $status];
@endphp
<span class="{{ $cls }}">{{ $label }}</span>
