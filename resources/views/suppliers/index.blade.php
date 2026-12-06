<x-layouts.app title="Suppliers">
    <div x-data="{
        form: {
            id: null,
            name: '',
            phone: '',
            email: '',
            address: '',
            status: true
        },
        create() {
            this.form = { id: null, name: '', phone: '', email: '', address: '', status: true };
            $dispatch('open-modal', 'supplier-form')
        },
        edit(supplier) {
            this.form = { id: supplier.id, name: supplier.name, phone: supplier.phone, email: supplier.email, address: supplier.address, status: supplier.status === 'active' };
            $dispatch('open-modal', 'supplier-form')
        },
    }">
        <x-ui.page-header title="Suppliers" subtitle="Keep supplier contacts and purchasing history together.">
            <x-ui.button @click="create()" icon="plus">Add supplier</x-ui.button>
        </x-ui.page-header>

        <x-ui.card :padded="false">
            <form method="GET" action="{{ route('suppliers.index') }}" class="flex flex-wrap items-center gap-3 p-4">
                <x-ui.search name="search" placeholder="Search name, phone or email" class="max-w-sm flex-1" />
                <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
                @if ($search !== '')
                    <x-ui.button :href="route('suppliers.index')" variant="ghost">Clear</x-ui.button>
                @endif
            </form>

            <x-ui.table>
                <x-slot:head>
                    <tr>
                        <th>Supplier</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Address</th>
                        <th class="text-right">Purchase orders</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </x-slot:head>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td class="font-medium">{{ $supplier->name }}</td>
                        <td class="font-money text-neutral-600">{{ $supplier->phone }}</td>
                        <td class="text-neutral-600">{{ $supplier->email }}</td>
                        <td class="max-w-xs truncate text-neutral-600">{{ $supplier->address }}</td>
                        <td class="text-right font-money">{{ $supplier->purchase_orders_count }}</td>
                        <td>
                            <x-form.status-toggle :action="route('suppliers.status', $supplier)" :status="$supplier->status" :label="'Set ' . $supplier->name . ' status'" />
                        </td>
                        <td class="text-right">
                            <div class="flex justify-end gap-1">
                                <x-ui.button @click="edit({{ Js::from($supplier) }})" variant="edit" size="sm"
                                    icon="pencil" aria-label="Edit {{ $supplier->name }}">Edit
                                </x-ui.button>
                                {{-- @if ($supplier->purchase_orders_count === 0)
                                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}"
                                        onsubmit="return confirm('Delete this supplier?')">
                                        @csrf @method('DELETE')
                                        <x-ui.button type="submit" variant="delete" size="sm" icon="trash"
                                            aria-label="Delete {{ $supplier->name }}">Delete</x-ui.button>
                                    </form>
                                @endif --}}
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-sm text-ink-muted">No suppliers found. Add
                            a
                            supplier to start tracking purchases.</td>
                    </tr>
                @endforelse
            </x-ui.table>
            <div class="border-t border-line px-5 py-3">{{ $suppliers->onEachSide(1)->links() }}</div>
        </x-ui.card>

        <x-ui.modal name="supplier-form" title="Supplier" description="Name it the way your staff say it out loud.">
            <form id="supplier-form" method="POST"
                :action="form.id ? '{{ url('admin/supplier') }}/' + form.id : '{{ route('suppliers.store') }}'"
                class="space-y-4">
                @csrf
                <template x-if="form.id">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <x-form.input label="Name" name="name" x-model="form.name" required />
                <x-form.input label="Phone" name="phone" x-model="form.phone" required />
                <x-form.input label="Email" name="email" x-model="form.email" required />
                <x-form.textarea label="Address" name="address" x-model="form.address" />
                <x-form.toggle name="status" label="Active" hint="Inactive categories are hidden from the POS."
                    x-model="form.status" />
            </form>
            <x-slot:footer>
                <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'supplier-form')">Cancel</x-ui.button>
                <x-ui.button type="submit" form="supplier-form">Save supplier</x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-layouts.app>
