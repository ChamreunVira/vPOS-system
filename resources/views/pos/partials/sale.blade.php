{{-- Fixed-size sidebar: height no longer depends on the number of cart lines --}}
<aside
    class="flex h-[76dvh] min-h-0 w-full shrink-0 flex-col border-t border-line bg-white sm:h-[82dvh] lg:h-auto lg:w-100 lg:border-l lg:border-t-0">

    {{-- Header: icon-only actions so Hold / Resume never break the layout --}}
    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-2 border-b border-line px-5 py-3">
        <h2 class="flex min-w-0 items-center gap-2 text-base font-semibold">
            <x-ui.icon name="cart" class="size-5 shrink-0" />
            <span class="truncate">{{ __('Current sale') }}</span>
            <span
                class="shrink-0 whitespace-nowrap rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-medium tabular-nums"
                x-text="itemCount + ' items'"></span>
        </h2>

        <div class="flex shrink-0 items-center gap-1">
            <button type="button" x-show="heldSales.length" x-cloak @click="resumeSale()"
                class="inline-flex h-10 items-center justify-center gap-1 rounded-lg px-2 text-neutral-800 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                aria-label="{{ __('Resume held sale') }}" title="{{ __('Resume held sale') }}">
                <x-ui.icon name="play" class="size-4" />
                <span class="rounded-full bg-neutral-950 px-1.5 text-xs font-semibold tabular-nums text-white"
                    x-text="heldSales.length"></span>
            </button>

            <button type="button" @click="holdSale()" :disabled="!cart.length"
                class="inline-flex size-10 items-center justify-center rounded-lg text-neutral-800 hover:bg-neutral-100 disabled:cursor-not-allowed disabled:text-neutral-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                aria-label="{{ __('Hold current sale') }}" title="{{ __('Hold current sale') }}">
                <x-ui.icon name="pause" class="size-5" />
            </button>

            <button type="button" @click="requestClearCart('{{ __('Clear all items from this sale?') }}')"
                :disabled="!cart.length"
                class="inline-flex size-10 items-center justify-center rounded-lg text-red-700 hover:bg-red-50 disabled:cursor-not-allowed disabled:text-neutral-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700"
                aria-label="{{ __('Clear all items') }}" title="{{ __('Clear all items') }}">
                <x-ui.icon name="trash" class="size-5" />
            </button>
        </div>
    </div>

    {{-- Customer --}}
    <div class="border-b border-line px-5 py-3">
        <label class="mb-1.5 flex items-center gap-2 text-xs font-semibold text-neutral-700" for="pos-customer">
            <x-ui.icon name="user" /> {{ __('Customer') }}
        </label>
        <select id="pos-customer" x-model="customerId"
            class="h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950 focus-visible:ring-offset-2">
            <option value="">{{ __('Walk-in customer') }}</option>
            <template x-for="customer in config.customers" :key="customer.id">
                <option :value="customer.id" x-text="customer.name"></option>
            </template>
        </select>
    </div>

    <ul
        class="min-h-0 flex-1 divide-y divide-neutral-100 overflow-y-auto overscroll-contain scrollbar-gutter:stable_both-edges">
        <template x-for="line in cart" :key="line.id">
            {{-- 3 fixed columns: [image] [name + qty controls] [remove + line total] --}}
            <li class="grid grid-cols-[2.75rem_minmax(0,1fr)_5rem] items-center gap-x-3 gap-y-1.5 bg-white px-4 py-3">
                {{-- Image --}}
                <span
                    class="row-span-2 flex size-11 shrink-0 items-center justify-center self-start overflow-hidden rounded-lg bg-neutral-100">
                    <img :src="line.image || '{{ asset('images/product-placeholder.svg') }}'" :alt="line.name"
                        class="size-full object-cover">
                </span>

                {{-- Name + unit price --}}
                <div class="col-start-2 row-start-1 min-w-0">
                    <p class="truncate text-sm font-medium" x-text="line.name"></p>
                    <p class="font-money truncate text-xs tabular-nums text-ink-muted"
                        x-text="usd(line.price) + ' each'"></p>
                </div>

                <button type="button" @click="removeFromCart(line)"
                    class="col-start-3 row-start-1 -my-2 -mr-3 inline-flex size-11 items-center justify-center justify-self-end rounded-lg text-red-700 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700"
                    aria-label="{{ __('Remove item') }}" title="{{ __('Remove item') }}">
                    <x-ui.icon name="trash" class="size-5" />
                </button>

                {{-- Quantity controls --}}
                <div role="group"
                    class="col-start-2 row-start-2 flex w-fit shrink-0 items-center rounded-lg border border-neutral-300"
                    :aria-label="'Quantity controls for ' + line.name">
                    <button type="button" @click="decrease(line)"
                        class="inline-flex size-8 shrink-0 items-center justify-center text-neutral-800 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-neutral-950"
                        aria-label="{{ __('Decrease quantity') }}" title="{{ __('Decrease quantity') }}">
                        <x-ui.icon name="minus" class="size-4" />
                    </button>
                    <input x-show="line.allowDecimal" type="number" min="0.01" step="0.01"
                        :max="line.stock" x-model.number="line.quantity"
                        @change="line.quantity = Number.isFinite(Number($event.target.value)) ? Math.max(0.01, Math.min(line.stock, Math.round(Number($event.target.value) * 100) / 100)) : 0.01"
                        class="font-money h-10 w-16 shrink-0 border-0 bg-transparent p-0 text-center text-sm tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                        :aria-label="'Quantity for ' + line.name">

                    <span x-show="!line.allowDecimal"
                        class="font-money inline-block min-w-8 shrink-0 text-center text-sm tabular-nums"
                        x-text="line.quantity"></span>

                    <button type="button" @click="increase(line)" :disabled="line.quantity >= line.stock"
                        class="inline-flex size-8 shrink-0 items-center justify-center text-neutral-800 hover:bg-neutral-100 disabled:cursor-not-allowed disabled:text-neutral-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-neutral-950"
                        aria-label="{{ __('Increase quantity') }}" title="{{ __('Increase quantity') }}">
                        <x-ui.icon name="plus" class="size-4" />
                    </button>
                </div>

                {{-- Line total --}}
                <span
                    class="font-money col-start-3 row-start-2 whitespace-nowrap text-right text-sm font-semibold tabular-nums"
                    x-text="usd(line.price * line.quantity)"></span>
            </li>
        </template>
        <li x-show="! cart.length" x-cloak class="px-4 py-8">
            <x-ui.empty-state icon="cart" :title="__('Your sale is empty')" :description="__('Scan a barcode or tap a product to add it here.')" />
        </li>
    </ul>

    <div x-show="removedLine" x-cloak role="status" aria-live="polite"
        class="mx-4 mb-2 flex shrink-0 items-center justify-between gap-3 rounded-lg bg-neutral-950 px-3 py-2 text-sm text-white">
        <span>{{ __('Item removed') }}</span>
        <button type="button" @click="undoRemove()"
            class="inline-flex min-h-9 items-center gap-1.5 rounded-md px-2 font-semibold underline underline-offset-2 hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
            <x-ui.icon name="undo" /> {{ __('Undo') }}
        </button>
    </div>

    {{-- Pinned checkout panel --}}
    <div
        class="shrink-0 space-y-3 border-t border-line bg-white px-5 py-3 text-sm shadow-[0_-4px_12px_rgba(0,0,0,0.04)]">

        {{-- Discount --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 font-medium text-neutral-800">
                <x-ui.icon name="percent" /> {{ __('Discount') }}
            </span>
            <div class="flex flex-wrap gap-1.5">
                @foreach (config('vpos.discount_options') as $percent)
                    <button type="button" @click="discountPercent = {{ $percent }}"
                        :aria-pressed="discountPercent === {{ $percent }}"
                        :class="discountPercent === {{ $percent }} ?
                            'bg-neutral-950 text-white ring-2 ring-neutral-950 ring-offset-1 font-bold' :
                            'border border-neutral-300 bg-white text-neutral-800 hover:bg-neutral-50'"
                        class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 text-xs font-medium transition duration-150 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950 focus-visible:ring-offset-2">
                        <x-ui.icon name="check" x-show="discountPercent === {{ $percent }}" x-cloak
                            class="size-3.5" />
                        {{ $percent }}%
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Totals --}}
        <dl class="space-y-1">
            <div class="flex justify-between tabular-nums">
                <dt class="text-ink-muted">Subtotal</dt>
                <dd class="font-money" x-text="usd(subtotal)"></dd>
            </div>
            <div class="flex justify-between tabular-nums" x-show="discountPercent > 0" x-cloak>
                <dt class="text-ink-muted" x-text="'Discount · ' + discountPercent + '%'"></dt>
                <dd class="font-money" x-text="'−' + usd(discountAmount)"></dd>
            </div>
            <div class="flex justify-between tabular-nums">
                <dt class="text-ink-muted">VAT · {{ config('vpos.vat_rate') }}%</dt>
                <dd class="font-money" x-text="usd(vatAmount)"></dd>
            </div>
        </dl>
        <div class="flex items-end justify-between border-t border-dashed border-line pt-3">
            <span class="inline-flex items-center gap-2 text-base font-bold">
                <x-ui.icon name="wallet" class="size-5" /> {{ __('Total') }}
            </span>
            <span class="text-right">
                <span class="font-money block text-3xl font-bold tabular-nums tracking-tight"
                    x-text="usd(total)"></span>
                <span class="font-money text-xs tabular-nums text-ink-muted" x-text="khr(total)"></span>
            </span>
        </div>

        {{-- Payment methods --}}
        <div class="grid grid-cols-3 gap-2" role="group" aria-label="{{ __('Payment method') }}">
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
                    {{-- <x-ui.icon name="check" x-show="method === '{{ $key }}'" x-cloak
                        class="absolute right-2 top-2 size-4" /> --}}
                </button>
            @endforeach
        </div>

        {{-- Checkout errors (hidden while the payment modal is open; the modal shows its own) --}}
        <div x-show="checkoutError && !paymentOpen" x-cloak role="alert"
            class="flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-950 ring-1 ring-red-200">
            <x-ui.icon name="alert-triangle" class="mt-0.5 size-4" />
            <span class="min-w-0 flex-1" x-text="checkoutError"></span>
            <button type="button" @click="completeSale()" :disabled="completing"
                class="inline-flex min-h-9 items-center gap-1 rounded-md px-2 font-semibold underline disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-800">
                <x-ui.icon name="refresh" /> {{ __('Retry') }}
            </button>
        </div>

        {{-- Opens the payment modal, where the cash received input lives --}}
        <x-ui.button size="lg" class="w-full" x-bind:disabled="!cart.length" @click="openPayment()">
            <x-ui.icon name="wallet" class="mr-2 size-5" />
            <span x-text="'Collect payment · ' + usd(total)"></span>
        </x-ui.button>
        <p x-show="!cart.length" class="text-center text-xs font-medium text-neutral-700">
            {{ __('Add items first to complete this sale.') }}
        </p>
    </div>
</aside>
