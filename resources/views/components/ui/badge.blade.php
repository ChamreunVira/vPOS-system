@props(['variant' => 'soft'])

<span {{ $attributes->class([
    'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
    match ($variant) {
        'solid' => 'bg-emerald-950 text-white',
        'outline' => 'border border-emerald-400 text-emerald-700',
        'dashed' => 'border border-dashed border-neutral-500 text-neutral-700',
        'success' => 'border border-emerald-200 bg-emerald-50 text-emerald-800',
        'info' => 'border border-sky-200 bg-sky-50 text-sky-800',
        'warning' => 'border border-amber-200 bg-amber-50 text-amber-900',
        'danger' => 'border border-rose-200 bg-rose-50 text-rose-800',
        'neutral' => 'border border-neutral-200 bg-neutral-100 text-neutral-700',
        'violet' => 'border border-violet-200 bg-violet-50 text-violet-800',
        default => 'bg-emerald-100 text-emerald-800',
    },
]) }}>
    {{ $slot }}
</span>
