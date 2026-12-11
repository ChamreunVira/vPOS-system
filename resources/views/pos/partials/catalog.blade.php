<?php
$businessName = App\Models\Setting::get('business.name');
?>
<section class="flex min-h-0 min-w-0 flex-1 flex-col">
    <header class="flex flex-wrap items-center gap-2 border-b border-line bg-white px-3 py-2 sm:gap-3 sm:px-4 sm:py-3">
        <x-ui.button :href="route('dashboard')" variant="ghost" size="md" icon="arrow-left" :aria-label="__('Back to dashboard')"
            :title="__('Back to dashboard')"></x-ui.button>
        <div class="min-w-0 leading-tight">
            <p class="truncate text-sm font-semibold">{{ $businessName }}</p>
            <p class="truncate text-xs text-ink-muted">{{ config('vpos.register') }} ·
                {{ auth()->user()->name }}</p>
        </div>

        <form method="POST" action="{{ route('pos.scan') }}" @submit.prevent="submitScan($event.target)"
            class="relative ml-auto w-full sm:w-80">
            @csrf
            <x-ui.icon name="search"
                class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400" />

            <input x-ref="search" x-model="query" type="text" name="code" inputmode="search" autocomplete="off"
                autofocus placeholder="{{ __('Search or scan barcode (F2)') }}"
                aria-label="{{ __('Search products or scan barcode') }}"
                class="h-10 w-full rounded-lg border border-neutral-300 pl-9 pr-20 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950 focus-visible:ring-offset-2">

            <div class="absolute right-1 top-1 flex items-center gap-0.5">
                <button type="button" x-show="query" x-cloak @click="query = ''; $refs.search.focus()"
                    class="inline-flex size-8 items-center justify-center rounded-md text-neutral-500 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                    aria-label="{{ __('Clear product search') }}" title="{{ __('Clear search') }}">
                    <x-ui.icon name="x" />
                </button>
                <button type="button" @click="startBarcodeScanner()"
                    class="inline-flex size-8 items-center justify-center rounded-md text-neutral-800 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                    aria-label="{{ __('Scan barcode with camera') }}" title="{{ __('Scan barcode with camera') }}">
                    <x-ui.icon name="scan" />
                </button>
            </div>
        </form>

        <x-ui.button type="button" variant="secondary" @click="openMobileScannerModal()" class="relative">
            <span class="flex items-center gap-1.5">
                <x-ui.icon name="smartphone" class="size-4" />
                <span>{{ __('Mobile scanner') }}</span>
                <span x-show="isMobileConnected" x-cloak class="size-2 rounded-full bg-emerald-500 animate-pulse"
                    title="Mobile connected"></span>
            </span>
        </x-ui.button>
    </header>

    <div class="flex items-center gap-3 border-b border-line bg-white px-4 py-2.5">
        <label for="pos-category" class="shrink-0 text-sm font-medium text-neutral-700">
            {{ __('Category') }}
        </label>
        <select id="pos-category" x-model="category"
            class="h-10 min-w-0 max-w-full rounded-lg border border-neutral-300 bg-white px-3 text-sm text-neutral-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950 focus-visible:ring-offset-2">
            <template x-for="name in categories" :key="name">
                <option :value="name" x-text="name"></option>
            </template>
        </select>
        <span class="ml-auto shrink-0 text-xs tabular-nums text-ink-muted"
            x-text="filteredProducts.length + ' products'"></span>
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto p-4 scrollbar-gutter:stable_both-edges">
        <p x-show="notice" x-cloak role="status" aria-live="polite"
            class="mb-3 flex items-center gap-2 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-950 ring-1 ring-sky-200">
            <x-ui.icon name="info" class="size-4" />
            <span x-text="notice"></span>
        </p>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
            <template x-for="product in filteredProducts" :key="product.id">
                <button type="button" @click="addToCart(product)"
                    :disabled="product.stock < (product.unit?.allow_decimal ? 0.01 : 1)"
                    :aria-label="product.name + ', ' + usd(product.price) + (product.stock <= 0 ? ', out of stock' :
                        ', add to sale')"
                    :title="product.stock <= 0 ? '{{ __('Out of stock') }}' : (product.stock < (product.unit
                        ?.allow_decimal ? 0.01 : 1) ? '{{ __('Not enough stock for one item') }}' : '')"
                    class="group relative flex min-h-44 flex-col rounded-xl border border-line bg-white p-3 text-left shadow-sm transition duration-150 hover:border-neutral-950 hover:shadow-md active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:opacity-70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950 focus-visible:ring-offset-2">
                    <span
                        class="absolute right-3 top-3 inline-flex size-9 items-center justify-center rounded-full bg-neutral-950 text-white transition group-hover:scale-105">
                        <x-ui.icon name="plus" class="size-5" />
                    </span>
                    <span
                        class="flex aspect-4/3 items-center justify-center overflow-hidden rounded-lg bg-neutral-100 text-5xl">
                        <img :src="product.image_url || '{{ asset('images/product-placeholder.svg') }}'"
                            :alt="product.name" class="size-full object-cover">
                    </span>
                    <span class="mt-3 line-clamp-2 min-h-10 text-sm font-medium" x-text="product.name"></span>
                    <span class="mt-2 flex w-full items-end justify-between gap-2">
                        <span class="font-money text-base font-bold tabular-nums" x-text="usd(product.price)"></span>
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-xs font-semibold"
                            :class="product.stock <= 0 ? 'bg-red-100 text-red-950' : (product.stock <= product
                                .min_stock ? 'bg-amber-100 text-amber-950' :
                                'bg-neutral-100 text-neutral-800')">
                            <x-ui.icon name="alert-triangle" x-show="product.stock <= product.min_stock"
                                class="size-3.5" />
                            <span
                                x-text="product.stock <= 0 ? '{{ __('Out of stock') }}' : (product.stock <= product.min_stock ? formatQuantity(product.stock) + ' {{ __('left') }}' : formatQuantity(product.stock) + ' {{ __('in stock') }}')"></span>
                        </span>
                    </span>
                </button>
            </template>
        </div>
        <div x-show="! filteredProducts.length" x-cloak
            class="mx-auto flex max-w-md flex-col items-center py-16 text-center">
            <x-ui.icon name="search" class="size-8 text-neutral-400" />
            <p class="mt-3 font-medium text-neutral-900">{{ __('No products found') }}</p>
            <p class="mt-1 text-sm text-neutral-600">{{ __('Try another search or scan a barcode.') }}</p>
            <button type="button" @click="query = ''; category = 'All'"
                class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-lg border border-neutral-300 px-4 text-sm font-semibold text-neutral-900 hover:bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950">
                <x-ui.icon name="refresh" /> {{ __('Clear filters') }}
            </button>
        </div>
    </div>
</section>
