<x-layouts.app title="Customers">
    <x-ui.page-header title="Customers" subtitle="The neighbours who shop with you.">
        <x-ui.button icon="user-plus" @click="$dispatch('open-modal', 'customer-form')">Add customer</x-ui.button>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <div class="p-4"><x-ui.search class="max-w-sm" placeholder="Search by name or phone" /></div>
        <x-ui.table>
            <x-slot:head>
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th class="text-right">Orders</th>
                    <th class="text-right">Total spent</th>
                    <th>Last visit</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </x-slot:head>
            @foreach ($customers as $customer)
                <tr>
                    <td><a href="{{ route('customers.show', $customer['id']) }}"
                            class="flex items-center gap-3 font-medium hover:underline"><x-ui.avatar :name="$customer['name']"
                                size="sm" /> {{ $customer['name'] }}</a></td>
                    <td class="font-money text-neutral-600">{{ $customer['phone'] }}</td>
                    <td class="text-right font-money">{{ $customer['orders_count'] }}</td>
                    <td class="text-right"><x-ui.money :amount="$customer['total_spent']" /></td>
                    <td class="text-neutral-600">{{ $customer['last_visit'] }}</td>
                    <td>
                        <x-form.status-toggle :action="route('customers.status', $customer['id'])"
                            :status="$customer['status']" :label="'Set '.$customer['name'].' status'" />
                    </td>
                    <td class="text-right">
                        <div class="flex justify-end gap-1">
                            <x-ui.button :href="route('customers.show', $customer['id'])" variant="view" size="sm" icon="arrow-up-right"
                                aria-label="View">View</x-ui.button>
                            <x-ui.button :href="route('customers.edit', $customer['id'])" variant="edit" size="sm" icon="pencil"
                                aria-label="Edit">Edit</x-ui.button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
        <x-ui.pagination :to="$customers->count()" :total="$customers->count()" />
    </x-ui.card>

    <x-ui.modal name="customer-form" title="Add customer" description="Save contact details to speed up future sales." :open="old('_modal') === 'customer-create'">
        <form id="customer-form" method="POST" action="{{ route('customers.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal" value="customer-create">

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input class="sm:col-span-2" label="Full name" name="name" required />
                <x-form.input label="Phone" name="phone" type="tel" placeholder="+855 12 345 678" />
                <x-form.input label="Email" name="email" type="email" />
                <div class="sm:col-span-2"><x-form.textarea label="Address" name="address" rows="2" /></div>
                <div class="sm:col-span-2"><x-form.textarea label="Notes" name="notes" rows="2" hint="Only staff can see this." /></div>
                <div class="sm:col-span-2"><x-form.toggle name="status" label="Active customer" :checked="true" /></div>
            </div>
        </form>

        <x-slot:footer>
            <x-ui.button variant="secondary" @click="$dispatch('close-modal', 'customer-form')">Cancel</x-ui.button>
            <x-ui.button type="submit" form="customer-form" icon="check">Save customer</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</x-layouts.app>
