<x-layouts.pos>
    <div x-data="posTerminal({
        products: @js($products),
        config: {
            vatRate: {{ config('vpos.vat_rate') }},
            exchangeRate: {{ config('vpos.exchange_rate') }},
            customers: @js($customers),
            checkoutUrl: '{{ route('pos.checkout') }}',
            khqrCheckBaseUrl: '{{ url('/admin/pos/khqr/check') }}',
            scannerSessionUrl: '{{ route('pos.scanner.session') }}',
            scannerStatusUrl: '{{ route('pos.scanner.status') }}',
            scannerRegenerateUrl: '{{ route('pos.scanner.regenerate') }}',
            scannerDisconnectUrl: '{{ route('pos.scanner.disconnect') }}',
            scannerEventsUrl: '{{ route('pos.scanner.events') }}',
        },
    })" @keydown.window="handleShortcut($event)"
        class="flex h-full flex-col bg-canvas lg:flex-row [&_button:focus-visible]:outline-none [&_button:focus-visible]:ring-2 [&_button:focus-visible]:ring-neutral-950 [&_input:focus-visible]:outline-none [&_input:focus-visible]:ring-2 [&_input:focus-visible]:ring-neutral-950 [&_select:focus-visible]:outline-none [&_select:focus-visible]:ring-2 [&_select:focus-visible]:ring-neutral-950 motion-reduce:[&_button]:transition-none">

        @include('pos.partials.catalog')
        @include('pos.partials.sale')
        @include('pos.partials.barcode-scanner')
        @include('pos.partials.payment')
        @include('pos.partials.receipt')
        @include('pos.partials.mobile-scanner')
        @include('pos.partials.khqr')
    </div>
</x-layouts.pos>
