{{-- Mobile scanner modal --}}
<div x-show="mobileModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog"
    aria-modal="true" aria-labelledby="mobile-scanner-modal-title" @keydown.tab.prevent="trapDialogFocus($event)"
    @click.self="closeDialog('mobileModalOpen')">
    <button type="button" tabindex="-1" class="absolute inset-0 bg-neutral-950/60 backdrop-blur-xs"
        aria-label="{{ __('Close mobile scanner') }}" @click="closeDialog('mobileModalOpen')"></button>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <header class="flex items-center justify-between pb-4 border-b border-line">
            <div class="flex items-center gap-2.5">
                <span class="flex size-9 items-center justify-center rounded-xl bg-neutral-100 text-neutral-900">
                    <x-ui.icon name="smartphone" class="size-5" />
                </span>
                <div>
                    <h2 id="mobile-scanner-modal-title" class="text-base font-semibold text-neutral-950 leading-tight">
                        Mobile Barcode Scanner
                    </h2>
                    <p class="text-xs text-ink-muted">Scan products with your phone into this POS cart</p>
                </div>
            </div>
            <button type="button" data-mobile-close @click="closeDialog('mobileModalOpen')"
                class="inline-flex size-11 items-center justify-center rounded-lg text-neutral-700 hover:text-neutral-950 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                aria-label="{{ __('Close mobile scanner') }}" title="{{ __('Close') }}">
                <x-ui.icon name="x" class="size-5" />
            </button>
        </header>

        {{-- Connection Status Banner --}}
        <div class="my-4 flex items-center justify-between rounded-xl px-3.5 py-2.5 text-xs font-medium"
            :class="isMobileConnected ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' :
                'bg-neutral-100 text-neutral-700 border border-neutral-200'">
            <div class="flex items-center gap-2">
                <span class="flex size-2 rounded-full"
                    :class="isMobileConnected ? 'bg-emerald-500 animate-pulse' : 'bg-neutral-400'"></span>
                <span
                    x-text="isMobileConnected ? 'Mobile scanner connected & active' : 'No mobile device connected'"></span>
            </div>
            <button type="button" x-show="isMobileConnected" @click="disconnectMobileScanner()"
                class="font-semibold text-rose-600 hover:underline">
                Disconnect
            </button>
        </div>

        <div x-show="mobileError" x-cloak role="alert"
            class="mb-4 flex items-start justify-between gap-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-950 ring-1 ring-red-200">
            <span class="flex items-center gap-2"><x-ui.icon name="alert-triangle" /> <span
                    x-text="mobileError"></span></span>
            <button type="button" @click="fetchMobileSession()"
                class="inline-flex min-h-9 shrink-0 items-center gap-1 rounded-md px-2 font-semibold underline focus-visible:ring-2 focus-visible:ring-red-800">
                <x-ui.icon name="refresh" /> {{ __('Retry') }}
            </button>
        </div>

        {{-- Tabs: QR Code vs Direct Pairing Code --}}
        <div class="flex border-b border-line mb-4">
            <button type="button" @click="pairingTab = 'qr'"
                :class="pairingTab === 'qr' ? 'border-neutral-950 text-neutral-950 font-semibold' :
                    'border-transparent text-ink-muted hover:text-neutral-800'"
                class="flex-1 py-2 text-center text-xs border-b-2 transition">
                Method A: QR Code
            </button>
            <button type="button" @click="pairingTab = 'code'"
                :class="pairingTab === 'code' ? 'border-neutral-950 text-neutral-950 font-semibold' :
                    'border-transparent text-ink-muted hover:text-neutral-800'"
                class="flex-1 py-2 text-center text-xs border-b-2 transition">
                Method B: Direct Code
            </button>
        </div>

        {{-- TAB 1: QR Code Pairing --}}
        <div x-show="pairingTab === 'qr'" class="flex flex-col items-center text-center space-y-3">
            <p class="text-xs text-ink-muted">Scan this QR code with your smartphone camera to connect:</p>

            <div
                class="relative flex size-52 items-center justify-center rounded-2xl border-2 border-dashed border-neutral-300 bg-white p-2 shadow-inner">
                <div id="desktop-pairing-qr" class="size-full flex items-center justify-center"></div>
                <div x-show="mobileLoading"
                    class="absolute inset-0 bg-white/90 flex flex-col items-center justify-center gap-2">
                    <span
                        class="size-6 rounded-full border-2 border-neutral-900 border-t-transparent animate-spin"></span>
                    <span class="text-xs text-neutral-600">Generating QR…</span>
                </div>
            </div>

            <div class="flex items-center gap-3 text-xs text-ink-muted">
                <span x-text="countdownText"></span>
                <span>·</span>
                <button type="button" @click="regenerateMobileCode()"
                    class="inline-flex items-center gap-1 font-semibold text-neutral-900 hover:underline">
                    <x-ui.icon name="refresh" class="size-3.5" />
                    <span>Refresh QR</span>
                </button>
            </div>
        </div>

        {{-- TAB 2: Direct code --}}
        <div x-show="pairingTab === 'code'" class="flex flex-col items-center text-center space-y-4 py-2">
            <p class="text-xs text-ink-muted">On your phone, open <span
                    class="font-mono font-medium text-neutral-900 underline">{{ url('/pos/scanner') }}</span>
                and enter:</p>

            <div class="rounded-2xl border border-neutral-200 bg-neutral-50 px-8 py-5">
                <p class="font-mono text-3xl font-bold tracking-widest text-neutral-950"
                    x-text="mobileSession?.pairing_code || '------'"></p>
            </div>

            <div class="flex items-center gap-3 text-xs text-ink-muted">
                <span x-text="countdownText"></span>
                <span>·</span>
                <button type="button" @click="regenerateMobileCode()"
                    class="inline-flex items-center gap-1 font-semibold text-neutral-900 hover:underline">
                    <x-ui.icon name="refresh" class="size-3.5" />
                    <span>Generate new code</span>
                </button>
            </div>
        </div>

        <div class="mt-6 pt-4 border-t border-line flex justify-end">
            <x-ui.button variant="secondary" size="sm"
                @click="closeDialog('mobileModalOpen')">{{ __('Done') }}</x-ui.button>
        </div>
    </div>
</div>
