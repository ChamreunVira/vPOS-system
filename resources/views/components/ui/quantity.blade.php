@props(['value'])

@php
    $quantity = (float) $value;
    $formattedQuantity = $quantity === 0.0
        ? '0'
        : rtrim(rtrim(number_format($quantity, 4, '.', ','), '0'), '.');
@endphp

<span {{ $attributes }}>{{ $formattedQuantity }}</span>
