@props(['status', 'label' => null])

{{-- One place that decides how every status looks. Add new statuses to the map. --}}
@php
    $variant = match ($status) {
        'active', 'completed', 'paid', 'received', 'in_stock', 'stock_in', 'purchase', 'in' => 'success',
        'pending', 'unpaid', 'low_stock' => 'warning',
        'out_of_stock', 'stock_out', 'out', 'cancelled', 'failed', 'damage' => 'danger',
        'inactive' => 'neutral',
        'partially_refunded' => 'violet',
        'refunded', 'return', 'adjustment', 'sale' => 'info',
        default => 'neutral',
    };
    $text = __($label ?? ucfirst(str_replace('_', ' ', $status)));
@endphp

<x-ui.badge :variant="$variant" {{ $attributes }}>{{ $text }}</x-ui.badge>
