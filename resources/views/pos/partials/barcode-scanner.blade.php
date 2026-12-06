{{-- Camera scanner modal --}}
<div x-show="scannerOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog" aria-modal="true" aria-labelledby="barcode-scanner-title"
    @keydown.tab.prevent="trapDialogFocus($event)">
    <button type="button" tabindex="-1" class="absolute inset-0 bg-neutral-950/60"
        aria-label="{{ __('Close camera scanner') }}" @click="stopBarcodeScanner()"></button>
    <div class="relative w-full max-w-lg rounded-xl bg-white p-5 shadow-xl">
        <header class="mb-4 flex items-start justify-between gap-4">
            <div>
                <h2 id="barcode-scanner-title" class="font-semibold text-neutral-950">Scan product barcode
                </h2>
                <p class="mt-1 text-sm text-ink-muted">Point camera at the barcode. Items will be added to this
                    sale.</p>
            </div>
            <button type="button" data-camera-close @click="stopBarcodeScanner()"
                class="inline-flex size-11 items-center justify-center rounded-lg text-neutral-700 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                aria-label="{{ __('Close camera scanner') }}" title="{{ __('Close') }}">
                <x-ui.icon name="x" class="size-5" />
            </button>
        </header>

        <div class="mb-3 flex flex-wrap items-center gap-3">
            <label for="barcode-camera" class="inline-flex items-center gap-2 text-sm font-medium">
                <x-ui.icon name="camera" /> {{ __('Camera') }}
            </label>

            <select id="barcode-camera" x-model="cameraFacingMode" @change="switchBarcodeCamera()"
                class="min-h-11 rounded-lg border border-neutral-300 px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950">
                <option value="environment">Rear camera</option>
                <option value="user">Front camera</option>
            </select>
        </div>
        <div
            class="relative overflow-hidden rounded-xl bg-neutral-950 min-h-65 flex items-center justify-center">
            <div id="pos-barcode-reader" class="w-full"></div>
            <div x-show="scannerLoading"
                class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-neutral-950/80 text-white">
                <x-ui.icon name="scan" class="size-8 animate-pulse text-neutral-300" />
                <span class="text-sm font-medium text-neutral-300">Starting camera…</span>
            </div>
            {{-- Reticle / Aiming Guide with top-to-bottom laser animation --}}
            <div x-show="!scannerLoading && !scannerMessage"
                class="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div
                    class="relative h-32 w-64 rounded-xl border-2 border-emerald-400/90 shadow-[0_0_16px_rgba(52,211,153,0.35)] overflow-hidden">
                    <div class="scanner-laser"></div>
                </div>
            </div>
        </div>

        <p x-show="scannedFeedback" x-cloak
            class="mt-2 rounded-lg bg-emerald-50 px-3 py-1.5 text-center text-xs font-semibold text-emerald-800"
            x-text="scannedFeedback"></p>
        <div x-show="scannerMessage" x-cloak role="alert"
            class="mt-2 flex items-start justify-between gap-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-950 ring-1 ring-amber-200">
            <span x-text="scannerMessage"></span>
            <button type="button" @click="startBarcodeScanner()"
                class="inline-flex min-h-9 shrink-0 items-center gap-1 rounded-md px-2 font-semibold underline focus-visible:ring-2 focus-visible:ring-amber-900">
                <x-ui.icon name="refresh" /> {{ __('Retry') }}
            </button>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
            <div class="flex items-center gap-4">
                <label class="flex items-center gap-2 text-xs font-medium text-neutral-700 cursor-pointer">
                    <input type="checkbox" x-model="continuousScan"
                        class="rounded border-neutral-300 text-neutral-950 focus:ring-neutral-950">
                    <span>Keep scanner open for multiple items</span>
                </label>
                <input type="file" x-ref="barcodeFileInput" accept="image/*" class="hidden"
                    @change="scanFromFile($event)">
                <button type="button"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg px-2 text-sm font-medium text-neutral-800 underline underline-offset-2 hover:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-950"
                    @click="$refs.barcodeFileInput.click()">
                    <x-ui.icon name="upload" /> {{ __('Upload image') }}
                </button>
            </div>
            <x-ui.button type="button" variant="secondary" size="sm"
                @click="stopBarcodeScanner()">Close scanner</x-ui.button>
        </div>
    </div>
</div>
