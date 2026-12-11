<?php
$businessName = App\Models\Setting::get('business.name');
?>

{{-- Receipt modal --}}
<div x-show="receiptOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog"
    aria-modal="true" aria-labelledby="receipt-modal-title" @keydown.tab.prevent="trapDialogFocus($event)"
    @click.self="closeDialog('receiptOpen')">
    <button type="button" tabindex="-1" class="absolute inset-0 bg-neutral-950/60" aria-label="{{ __('Close receipt') }}"
        @click="closeDialog('receiptOpen')"></button>
    <div class="relative flex max-h-full w-full max-w-md flex-col rounded-xl bg-white shadow-xl">
        <header class="border-b border-line px-6 py-4 text-center">
            <span
                class="mx-auto flex size-10 items-center justify-center rounded-full bg-emerald-700 text-white"><x-ui.icon
                    name="check" class="size-5" /></span>
            <h2 id="receipt-modal-title" class="mt-2 flex items-center justify-center gap-2 text-base font-semibold">
                <x-ui.icon name="receipt" /> {{ __('Payment received') }}
            </h2>
            <p class="text-sm text-ink-muted" x-text="lastSale && lastSale.number"></p>
            <button type="button" @click="closeDialog('receiptOpen')"
                class="absolute right-3 top-3 inline-flex size-11 items-center justify-center rounded-lg text-neutral-700 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                aria-label="{{ __('Close receipt') }}" title="{{ __('Close') }}">
                <x-ui.icon name="x" class="size-5" />
            </button>
        </header>
        <div class="overflow-y-auto bg-neutral-50 p-6">
            <div id="receipt" class="mx-auto w-full max-w-75 bg-white p-5 text-xs shadow-sm" x-show="lastSale">
                <template x-if="lastSale">
                    <div>
                        <div class="text-center">
                            <p class="text-sm font-semibold">{{ $businessName }}</p>
                            <p class="text-ink-muted" x-text="lastSale.placedAt"></p>
                            <p class="text-ink-muted" x-text="lastSale.customer"></p>
                        </div>
                        <div class="my-3 border-t border-dashed border-neutral-400"></div>
                        <template x-for="line in lastSale.lines" :key="line.id">
                            <div class="mb-1.5 flex justify-between gap-2"><span
                                    x-text="line.quantity + ' × ' + line.name"></span><span class="font-money"
                                    x-text="usd(line.price * line.quantity)"></span></div>
                        </template>
                        <div class="my-3 border-t border-dashed border-neutral-400"></div>
                        <div class="flex justify-between"><span>Subtotal</span><span class="font-money"
                                x-text="usd(lastSale.subtotal)"></span></div>
                        <div class="flex justify-between" x-show="lastSale.discountPercent > 0"><span
                                x-text="'Discount ' + lastSale.discountPercent + '%'"></span><span class="font-money"
                                x-text="'−' + usd(lastSale.discountAmount)"></span></div>
                        <div class="flex justify-between"><span>VAT
                                {{ config('vpos.vat_rate') }}%</span><span class="font-money"
                                x-text="usd(lastSale.vatAmount)"></span></div>
                        <div class="mt-2 flex justify-between text-sm font-semibold"><span>Total</span><span
                                class="font-money" x-text="usd(lastSale.total)"></span></div>
                        <div class="flex justify-between text-ink-muted"><span></span><span class="font-money"
                                x-text="khr(lastSale.total)"></span></div>
                        <div class="my-3 border-t border-dashed border-neutral-400"></div>
                        <div class="flex justify-between"><span
                                x-text="'Paid by ' + lastSale.method.toUpperCase()"></span><span class="font-money"
                                x-text="usd(lastSale.received)"></span></div>
                        <div class="flex justify-between"><span>Change</span><span class="font-money"
                                x-text="usd(lastSale.change)"></span></div>
                        <p class="mt-4 text-center text-ink-muted">Thank you. Come again!</p>
                    </div>
                </template>
            </div>
        </div>
        <footer class="grid grid-cols-1 gap-2 border-t border-line p-4 sm:grid-cols-2">
            <x-ui.button data-receipt-focus icon="plus" @click="startNewSale()">
                {{ __('New sale') }}
            </x-ui.button>
            <x-ui.button variant="secondary" icon="printer" @click="window.print()">
                {{ __('Print receipt') }}
            </x-ui.button>
        </footer>
    </div>
</div>
