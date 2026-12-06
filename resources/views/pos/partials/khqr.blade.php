{{-- KHQR Payment Modal --}}
<div x-show="khqrOpen" x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/35 p-4 backdrop-blur-[1px]"
    @mousedown.self="closeKhqrModal()" @keydown.tab.prevent="trapDialogFocus($event)">
    <div aria-labelledby="khqr-modal-title" aria-modal="true" role="dialog"
        class="relative max-h-[calc(100dvh-2rem)] w-full max-w-165 overflow-y-auto rounded-md border border-slate-200 bg-white p-5 shadow-2xl sm:p-6">
        <button type="button" data-khqr-close aria-label="{{ __('Close payment instructions') }}"
            class="absolute right-3 top-3 z-10 rounded-full p-1.5 text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-500"
            @click="closeKhqrModal()">
            <x-ui.icon name="x" class="size-4.5" />
        </button>

        <div class="grid gap-6 sm:grid-cols-[220px_minmax(0,1fr)] sm:items-center sm:gap-8">
            {{-- KHQR ID Card (20:29 official aspect ratio) --}}
            <section
                class="mx-auto flex aspect-20/29 w-full max-w-55 flex-col overflow-hidden rounded-lg border border-[#e1e1e1] bg-white shadow-[0_0_16px_rgba(0,0,0,0.1)]">
                <div class="flex h-[12%] shrink-0 items-center justify-center bg-[#E1232E] py-2">
                    <svg aria-label="KHQR" class="h-4 w-auto" viewBox="0 0 112 28" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path d="M8 5h4.2v7.2L19.4 5h5.2l-7.8 7.9L25 23h-5.3l-5.9-7.5-1.6 1.6V23H8V5Z" fill="#FFFFFF" />
                        <path d="M29 5h4.2v6.9h8.4V5h4.2v18h-4.2v-7.3h-8.4V23H29V5Z" fill="#FFFFFF" />
                        <path
                            d="M61.8 5c5.4 0 9.4 3.8 9.4 9 0 2.1-.6 3.9-1.7 5.3l3 3.7h-4.9l-1.5-1.9c-1.3.7-2.7 1.1-4.3 1.1-5.4 0-9.4-3.8-9.4-9s4-8.2 9.4-8.2Zm0 3.7c-3 0-5.1 2.2-5.1 5.3s2.1 5.3 5.1 5.3c.7 0 1.4-.1 2-.4l-2.3-2.9h4.4l.7.9c.2-.8.4-1.8.4-2.9 0-3.1-2.2-5.3-5.2-5.3Z"
                            fill="#FFFFFF" />
                        <path
                            d="M76.2 5h8.3c4.2 0 6.8 2.2 6.8 5.6 0 2.5-1.4 4.3-3.7 5l4.4 7.4h-4.8l-3.8-6.7h-3V23h-4.2V5Zm4.2 3.5v4.5h3.8c1.8 0 2.9-.8 2.9-2.2 0-1.5-1.1-2.3-2.9-2.3h-3.8Z"
                            fill="#FFFFFF" />
                    </svg>
                </div>

                <div class="shrink-0 px-5 pb-2 pt-3 text-left">
                    <p class="truncate text-[10px] font-medium uppercase leading-none text-black"
                        x-text="khqrData?.merchant_name || '{{ config('vpos.store') }}'"></p>
                    <p class="mt-1 text-[20px] font-bold leading-none text-black">
                        <span
                            x-text="khqrData?.amount != null ? '$' + Number(khqrData.amount).toFixed(2) : '$0.00'"></span>
                        <span class="text-[11px] font-semibold">USD</span>
                    </p>
                </div>

                <div
                    class="flex min-h-0 flex-1 items-center justify-center border-t border-dashed border-[#e1e1e1] px-4 py-2">
                    <div class="relative w-full max-w-45" :class="khqrExpired ? 'opacity-30 grayscale' : ''">
                        <div x-ref="khqrQrContainer"
                            class="aspect-square w-full [&_canvas]:block [&_canvas]:h-full! [&_canvas]:w-full! [&_img]:block [&_img]:h-full! [&_img]:w-full!">
                        </div>
                        <span aria-hidden="true"
                            class="pointer-events-none absolute left-1/2 top-1/2 flex h-9 w-9 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-[3px] border-white bg-black text-[20px] font-bold leading-none text-white shadow-sm">$</span>
                    </div>
                </div>

                <div
                    class="flex shrink-0 items-center justify-center gap-1.5 px-2 pb-3 text-[10px] font-medium text-slate-600">
                    <template x-if="!khqrExpired && !khqrError">
                        <span class="inline-flex items-center gap-1.5">
                            <span aria-hidden="true"
                                class="h-3 w-3 animate-pulse rounded-full border-2 border-sky-500"></span>
                            <span>{{ __('Waiting for payment') }}</span>
                            <span class="font-semibold tabular-nums" x-text="khqrCountdown"></span>
                        </span>
                    </template>
                    <template x-if="khqrExpired">
                        <span class="font-semibold text-red-600">{{ __('QR code expired') }}</span>
                    </template>
                    <template x-if="khqrError && !khqrExpired">
                        <span class="truncate font-semibold text-red-600" x-text="khqrError"></span>
                    </template>
                </div>
            </section>

            {{-- Payment Instructions --}}
            <section class="flex min-w-0 flex-col py-1 sm:py-0">
                <h2 id="khqr-modal-title" class="text-[21px] font-bold leading-tight text-slate-800">
                    {{ __('How to make payment?') }}
                </h2>

                <ol class="mt-4 list-inside list-decimal space-y-1.5 text-[12px] leading-[1.35] text-slate-700">
                    <li>{{ __('Open Bakong App') }}</li>
                    <li>{{ __('Tap "QR PAY"') }}</li>
                    <li>{{ __('Scan the KHQR code') }}</li>
                    <li>{{ __('Confirm and Done') }}</li>
                </ol>

                <div class="my-3.5 flex items-center gap-3 text-[12px] text-slate-400">
                    <span aria-hidden="true" class="h-px flex-1 bg-slate-200"></span>
                    <span>{{ __('or') }}</span>
                    <span aria-hidden="true" class="h-px flex-1 bg-slate-200"></span>
                </div>

                <ol class="list-inside list-decimal space-y-1.5 text-[12px] leading-[1.35] text-slate-700">
                    <li>{{ __('Open any Mobile Banking App that supports KHQR') }}</li>
                    <li>{{ __('Scan QR Code') }}</li>
                    <li>{{ __('Confirm and Done') }}</li>
                </ol>

                <p x-show="khqrError" x-cloak role="alert" x-text="khqrError"
                    class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-800 ring-1 ring-red-200">
                </p>

                <div aria-label="{{ __('Payment progress') }}"
                    class="mt-5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full transition-all duration-1000"
                        :class="khqrExpired || khqrError ? 'bg-red-500' : 'bg-sky-500'"
                        :style="'width: ' + khqrProgress + '%'"></div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-[12px] text-slate-500">
                    <div class="flex items-center gap-2">
                        <div
                            class="flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 shadow-sm">
                            <x-ui.icon name="clock" class="size-3.25 text-slate-600" />
                            <span class="font-semibold tabular-nums"
                                :class="khqrExpired ? 'text-red-600' : 'text-slate-700'"
                                x-text="khqrExpired ? '{{ __('QR code expired') }}' : khqrCountdown"></span>
                        </div>
                        <button type="button" x-show="!khqrExpired && !khqrError" @click="checkKhqrNow()"
                            :disabled="khqrChecking"
                            class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 disabled:opacity-50">
                            <x-ui.icon name="refresh" class="size-3"
                                x-bind:class="khqrChecking ? 'animate-spin' : ''" />
                            <span x-text="khqrChecking ? '{{ __('Checking…') }}' : '{{ __('Check now') }}'"></span>
                        </button>
                    </div>
                    <p class="font-medium text-slate-600">KHQR | Scan, Pay, Done</p>
                </div>
            </section>
        </div>
    </div>
</div>
