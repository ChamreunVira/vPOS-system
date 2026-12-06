{{-- resources/views/components/ui/empty-state.blade.php --}}
@props(['title', 'description' => null])

<div {{ $attributes->class('flex flex-col items-center gap-4 px-6 py-12 text-center') }}>
    <span class="flex size-14 items-center justify-center rounded-full bg-neutral-100 text-neutral-500">
        @isset($icon)
            {{ $icon }}
        @else
            <svg viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <circle cx="12" cy="8" r="3.5" />
                <path d="M5 20c0-3.5 3.1-6 7-6s7 2.5 7 6" stroke-linecap="round" />
            </svg>
        @endisset
    </span>

    <div class="max-w-sm space-y-1">
        <h3 class="text-base font-semibold text-neutral-950">{{ $title }}</h3>
        @if ($description)
            <p class="text-sm text-ink-muted">{{ $description }}</p>
        @endif
    </div>

    @if (!$slot->isEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>
