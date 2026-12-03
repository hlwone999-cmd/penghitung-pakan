@props(['v', 'size' => 'h-11 w-11 text-sm'])
<span {{ $attributes->merge(['class' => "tile $size"]) }} style="background-color: {{ $v['bg'] }}; color: {{ $v['fg'] }}">{{ $v['mono'] }}</span>
