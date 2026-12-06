<x-layouts.app title="Purchases">
    <x-ui.page-header title="Purchase orders"
        subtitle="Manage stock orders from suppliers, update costs, and receive inventory.">
        <x-ui.button :href="route('purchases.export', request()->only(['q', 'status', 'supplier_id', 'date']))" variant="secondary" icon="download">Export</x-ui.button>
        <x-ui.button :href="route('purchases.create')" icon="plus">New purchase order</x-ui.button>
    </x-ui.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat-card label="Total spend" icon="banknote">
            <x-ui.money :amount="$stats['total_spend']" />
        </x-ui.stat-card>
        <x-ui.stat-card label="Received orders" icon="package">
            {{ $stats['received_count'] }}
        </x-ui.stat-card>
        <x-ui.stat-card label="Pending orders" icon="clock">
            {{ $stats['pending_count'] }}
        </x-ui.stat-card>
        <x-ui.stat-card label="Total orders" icon="file-text">
            {{ $stats['total_count'] }}
        </x-ui.stat-card>
    </div>

    <x-ui.card :padded="false">
        <form method="GET" action="{{ route('purchases.index') }}"
            class="flex flex-wrap items-end gap-3 border-b border-line p-4">
            <x-ui.search name="q" :value="request('q')" class="min-w-56 flex-1"
                placeholder="Search PO #, supplier or notes" />

            <div class="w-40">
                <x-form.select label="Status" name="status" placeholder="All statuses" :options="['pending' => 'Pending', 'received' => 'Received', 'cancelled' => 'Cancelled']"
                    :value="request('status')" />
            </div>

            <div class="w-48">
                <x-form.select label="Supplier" name="supplier_id" placeholder="All suppliers" :options="$suppliers"
                    :value="request('supplier_id')" />
            </div>

            <div class="w-40">
                <x-form.input label="Ordered date" name="date" type="date" :value="request('date')" />
            </div>

            <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
            @if (request()->hasAny(['q', 'status', 'supplier_id', 'date']))
                <x-ui.button :href="route('purchases.index')" variant="ghost">Clear</x-ui.button>
            @endif
        </form>

        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th>PO Number</th>
                    <th>Supplier</th>
                    <th>Ordered Date</th>
                    <th>Received Date</th>
                    <th class="text-right">Items</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                    <th class="text-right"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @forelse ($purchases as $purchase)
                <tr>
                    <td>
                        <a href="{{ route('purchases.show', $purchase) }}"
                            class="font-medium text-neutral-900 hover:underline">
                            {{ $purchase->purchase_number }}
                        </a>
                        @if ($purchase->notes)
                            <p class="max-w-xs truncate text-xs text-neutral-500">{{ $purchase->notes }}</p>
                        @endif
                    </td>
                    <td>
                        <span class="font-medium">{{ $purchase->supplier?->name ?? 'Unknown supplier' }}</span>
                    </td>
                    <td class="whitespace-nowrap text-neutral-600">
                        {{ $purchase->ordered_at?->format('M j, Y') ?? '—' }}
                    </td>
                    <td class="whitespace-nowrap text-neutral-600">
                        {{ $purchase->received_at?->format('M j, Y') ?? '—' }}
                    </td>
                    <td class="text-right font-money">
                        {{ (int) $purchase->items->sum('quantity') }}
                    </td>
                    <td class="text-right font-money font-medium">
                        <x-ui.money :amount="$purchase->total" />
                    </td>
                    <td>
                        <x-ui.status :status="$purchase->status" />
                    </td>
                    <td class="text-right">
                        <div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false"
                            class="flex flex-col items-end gap-1">
                            <div class="flex items-center justify-end gap-1">
                                <x-ui.button :href="route('purchases.show', $purchase)" variant="view" size="sm" icon="arrow-up-right"
                                    aria-label="View {{ $purchase->purchase_number }}">View</x-ui.button>

                                @if ($purchase->canEdit() || $purchase->canCancel() || $purchase->canDelete())
                                    <x-ui.button type="button" variant="ghost" size="sm" icon="dots"
                                        :aria-label="'More actions for ' . $purchase->purchase_number" aria-haspopup="true" ::aria-expanded="open"
                                        @click="open = ! open" />
                                @endif
                            </div>

                            @if ($purchase->canEdit() || $purchase->canCancel() || $purchase->canDelete())
                                <div x-show="open" x-cloak
                                    class="w-48 rounded-lg border border-neutral-200 bg-white py-1 text-left shadow-lg">
                                    @if ($purchase->canEdit())
                                        <x-dropdown-link :href="route('purchases.edit', $purchase)" @click="open = false">
                                            {{-- <x-ui.button variant="edit" size="sm" icon="pencil"
                                                aria-label="Edit {{ $purchase->name }}"></x-ui.button> --}}
                                            Edit
                                        </x-dropdown-link>
                                    @endif

                                    @if ($purchase->canCancel())
                                        <form method="POST" action="{{ route('purchases.cancel', $purchase) }}"
                                            onsubmit="return confirm('Are you sure you want to cancel purchase order {{ $purchase->purchase_number }}?')">
                                            @csrf
                                            <button type="submit"
                                                class="block w-full px-4 py-2 text-start text-sm leading-5 text-amber-700 transition hover:bg-amber-50 focus:bg-amber-50 focus:outline-none">
                                                {{-- <x-ui.button variant="cancel" size="sm" icon="cancel"
                                                    aria-label="Edit {{ $supplier->name }}"></x-ui.button> --}}
                                                Cancel
                                            </button>
                                        </form>
                                    @endif

                                    @if ($purchase->canDelete())
                                        <form method="POST" action="{{ route('purchases.destroy', $purchase) }}"
                                            onsubmit="return confirm('Are you sure you want to delete purchase order {{ $purchase->purchase_number }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="block w-full px-4 py-2 text-start text-sm leading-5 text-red-600 transition hover:bg-red-50 focus:bg-red-50 focus:outline-none">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="px-5 py-12 text-center">
                        <x-ui.empty-state icon="file-text" title="No purchase orders found"
                            description="Create a purchase order to record new items and increase your stock." />
                    </td>
                </tr>
            @endforelse
        </x-ui.table>

        <div class="border-t border-line px-5 py-3">{{ $purchases->onEachSide(1)->links() }}</div>
    </x-ui.card>
</x-layouts.app>
