@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl bg-leaf-100 px-3 py-2 text-sm font-medium text-leaf-800']) }}>
        {{ $status }}
    </div>
@endif
