@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'input py-3 text-base sm:py-2.5 sm:text-sm']) }}>
