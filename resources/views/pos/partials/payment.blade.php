{{-- Payment modal: cash received input, quick amounts, numpad and change --}}
<div x-show="paymentOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog"
    aria-modal="true" aria-labelledby="payment-modal-title" @keydown.tab.prevent="trapDialogFocus($event)"
    @click.self="closeDialog('paymentOpen')">
    <button type="button" tabindex="-1" class="absolute inset-0 bg-neutral-950/60"
        aria-label="{{ __('Close payment dialog') }}" @click="closeDialog('paymentOpen')"></button>
    <div class="relative max-h-full w-full max-w-2xl overflow-y-auto rounded-xl bg-white shadow-xl">
        <header class="flex items-start justify-between border-b border-line px-6 py-4">
            <div>
                <h2 id="payment-modal-title" class="text-base font-semibold">{{ __('Collect payment') }}</h2>
                <p class="text-sm text-ink-muted"><span x-text="itemCount"></span> items</p>
            </div>
            <button type="button" data-payment-close @click="closeDialog('paymentOpen')"
                class="inline-flex size-11 items-center justify-center rounded-lg hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                aria-label="{{ __('Close payment dialog') }}" title="{{ __('Close') }}">
                <x-ui.icon name="x" class="size-5" />
            </button>
        </header>
        <div class="grid gap-6 p-6 md:grid-cols-5">
            <div class="space-y-4 md:col-span-3">
                <p x-show="checkoutError" x-cloak role="alert" x-text="checkoutError"
                    class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800"></p>
                {{-- <div class="grid grid-cols-3 gap-2">
                    @foreach ([
        'cash' => [__('Cash'), 'banknote', 'bg-emerald-500 ring-emerald-700', 'border-emerald-200 bg-emerald-50 text-emerald-950'],
        'khqr' => [__('KHQR'), 'qr-code', 'bg-red-500 ring-red-700', 'border-red-200 bg-red-50 text-red-950'],
        'card' => [__('Card'), 'credit-card', 'bg-blue-500 ring-blue-700', 'border-blue-200 bg-blue-50 text-blue-950'],
    ] as $key => [$label, $icon, $selectedColor, $unselectedColor])
                        <button type="button" @click="selectPaymentMethod('{{ $key }}')"
                            :aria-pressed="method === '{{ $key }}'"
                            :class="method === '{{ $key }}' ?
                                '{{ $selectedColor }} text-white ring-2 ring-offset-2' :
                                '{{ $unselectedColor }} hover:brightness-95'"
                            class="relative flex min-h-16 flex-col items-center justify-center gap-1.5 rounded-xl border p-3 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950">
                            <x-ui.icon :name="$icon" class="size-6" /> {{ $label }}
                            <x-ui.icon name="check" x-show="method === '{{ $key }}'" x-cloak
                                class="absolute right-2 top-2 size-4" />
                        </button>
                    @endforeach
                </div> --}}

                <div x-show="method === 'cash'" x-cloak class="space-y-3">
                    <label for="payment-cash-received" class="flex items-center gap-2 text-sm font-semibold">
                        <x-ui.icon name="banknote" /> {{ __('Cash received') }}
                    </label>
                    <div class="relative">
                        <span
                            class="font-money pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-600">$</span>
                        <input id="payment-cash-received" x-ref="paymentReceived" x-model="received" type="text"
                            inputmode="decimal" autocomplete="off"
                            @keydown.enter.prevent="canComplete && completeSale()"
                            class="font-money h-12 w-full rounded-lg border border-neutral-300 pl-7 pr-3 text-lg tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                            placeholder="{{ __('Enter amount') }}">
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="amount in quickAmounts" :key="amount">
                            <button type="button" @click="received = String(Number(amount.toFixed(2)))"
                                class="font-money min-h-11 rounded-lg border border-neutral-300 px-3 text-sm tabular-nums text-neutral-900 hover:bg-neutral-50 focus-visible:ring-2 focus-visible:ring-neutral-950"
                                x-text="amount === total ? 'Exact ' + usd(amount) : usd(amount)"></button>
                        </template>
                    </div>
                    <p x-show="receivedAmount > 0 && receivedAmount < total" x-cloak role="alert"
                        class="flex items-center gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-950 ring-1 ring-red-200">
                        <x-ui.icon name="alert-triangle" class="size-4" />
                        {{ __('Customer still owes') }} <span class="font-money font-bold tabular-nums"
                            x-text="usd(total - receivedAmount)"></span>.
                    </p>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '0', 'back'] as $key)
                            <button type="button" @click="pressKey('{{ $key }}')"
                                @if ($key === 'back') aria-label="{{ __('Delete last digit') }}" title="{{ __('Delete last digit') }}" @endif
                                class="font-money flex h-12 min-h-11 items-center justify-center rounded-lg bg-neutral-100 text-lg text-neutral-950 transition duration-150 hover:bg-neutral-200 active:scale-95 focus-visible:ring-2 focus-visible:ring-neutral-950 motion-reduce:transition-none">
                                @if ($key === 'back')
                                    <x-ui.icon name="chevron-left" class="size-5" />
                                @else
                                    {{ $key }}
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                <div x-show="method === 'khqr'" x-cloak
                    class="flex flex-col items-center gap-3 rounded-md   text-center">
                    <img src="{{ asset('images/qr_code.jpg') }}" alt="qr_code" class="object-cover h-100">
                    {{-- <p class="text-sm font-medium">
                        {{ __('Click Generate KHQR to create a dynamic payment QR code.') }}</p>
                    <p class="text-xs text-ink-muted">
                        {{ __('The customer scans with any Bakong or Cambodian banking app, and payment is verified automatically.') }}
                    </p> --}}
                </div>

                <div x-show="method === 'card'" x-cloak
                    class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-neutral-400 p-8 text-center">
                    <x-ui.icon name="credit-card" class="size-12" />
                    <p class="text-sm font-medium">Process the payment on your terminal, then complete the sale
                        after it is approved.</p>
                </div>
            </div>

            <div class="space-y-4 md:col-span-2">
                <div class="rounded-xl bg-neutral-100 p-4">
                    <p class="text-sm text-ink-muted">Amount due</p>
                    <p class="font-money text-3xl font-semibold tabular-nums" x-text="usd(total)"></p>
                    <p class="font-money text-sm tabular-nums text-ink-muted" x-text="khr(total)"></p>
                </div>
                <div x-show="method === 'cash'" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-sm font-semibold text-emerald-950">{{ __('Change to give') }}</p>
                    <p class="font-money text-3xl font-bold tabular-nums text-emerald-800" x-text="usd(change)"></p>
                    <p class="font-money text-sm tabular-nums text-emerald-900" x-text="khr(change)"></p>
                </div>
                <p>{{ __('Click Generate KHQR to create a dynamic payment QR code.') }}</p>
                <x-ui.button size="lg" class="w-full" @click="completeSale()" x-bind:disabled="!canComplete">
                    <span x-show="completing" x-cloak
                        class="mr-2 inline-flex size-4 animate-spin rounded-full border-2 border-current border-r-transparent"
                        aria-hidden="true"></span>
                    <x-ui.icon name="check" x-show="!completing" class="mr-2 size-5" />
                    <span
                        x-text="completing ? '{{ __('Saving sale…') }}' : (method === 'khqr' ? '{{ __('Generate KHQR') }}' : '{{ __('Complete sale') }}')"></span>
                </x-ui.button>
                <p x-show="!cart.length" class="text-center text-xs text-neutral-700">
                    {{ __('Add items first to complete this sale.') }}</p>
                <p x-show="cart.length && method === 'cash' && receivedAmount < total" x-cloak
                    class="text-center text-xs font-medium text-red-900">
                    {{ __('Enter') }} <span class="font-money tabular-nums"
                        x-text="usd(total - receivedAmount)"></span>
                    {{ __('more to complete the sale.') }}
                </p>
            </div>
        </div>
    </div>
</div>
