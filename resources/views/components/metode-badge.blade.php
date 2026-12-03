@props(['metode'])
@if ($metode === 'LP')
    <span class="badge-blue">LP</span>
@else
    <span class="badge-violet">Trial</span>
@endif
