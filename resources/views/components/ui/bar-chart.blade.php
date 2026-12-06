@props([
    'data' => [],
    'height' => 'h-56',
    'label' => 'Bar chart',
])

<div
    x-data="barChart({{ Js::from($data) }}, {{ Js::from($label) }})"
    {{ $attributes->class([$height, 'relative w-full']) }}
>
    <canvas
        x-ref="canvas"
        role="img"
        :aria-label="label"
    >
        {{ $label }}
    </canvas>
</div>
