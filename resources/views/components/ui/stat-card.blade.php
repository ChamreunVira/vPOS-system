@props(['label', 'delta' => null, 'hint' => null, 'icon' => null, 'tone' => 'neutral'])

{{-- The slot is the big value, e.g. <x-ui.money :amount="1284.5" /> or a plain number. --}}
<div class="rounded-xl bg-white border border-line p-5">
    <div class="flex items-center justify-between text-sm text-ink-muted">
        <span>{{ __($label) }}</span>
        @if ($icon)
            <div
                {{ $attributes->class([
                    'p-2 rounded-md',
                    'bg-surface' => $tone === 'neutral',
                    'bg-[#f8fbff]' => $tone === 'info',
                    'bg-[#f8fcf9]' => $tone === 'positive',
                    'bg-[#fbfaff]' => $tone === 'highlight',
                    'bg-[#fffdf8]' => $tone === 'caution',
                    'bg-[#fff9f9]' => $tone === 'critical',
                ]) }}>
                <x-ui.icon :name="$icon" class="size-8 text-neutral-400" />
            </div>
        @endif
    </div>
    <p class="mt-2 min-w-0 wrap-break-word text-xl font-semibold tracking-tight text-neutral-950 sm:text-2xl">
        {{ $slot }}</p>
    @if (!is_null($delta))
        <p class="mt-1.5 flex items-center gap-1 text-xs text-ink-muted">
            <span class="font-medium text-neutral-900">{{ $delta >= 0 ? '↑' : '↓' }} {{ abs($delta) }}%</span>
            {{ __('vs. yesterday') }}
        </p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ __($hint) }}</p>
    @endif
</div>
