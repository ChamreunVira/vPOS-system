{{-- resources/views/employees/index.blade.php --}}
<x-layouts.app title="Employees">
    <x-ui.page-header title="Employees" subtitle="Who can sign in, and what they can do.">
        <x-ui.button :href="route('employees.create')" icon="plus">Add employee</x-ui.button>
    </x-ui.page-header>

    <x-ui.tabs :tabs="['employees' => 'Employees', 'roles' => 'Roles & permissions']">
        {{-- ------------------------------------------------------------------ --}}
        {{-- Tab 1: Employees                                                   --}}
        {{-- ------------------------------------------------------------------ --}}
        <x-ui.tab-panel name="employees">
            <form method="GET" action="{{ route('employees.index') }}" role="search" class="mb-4 flex gap-2">
                <label for="employee-search" class="sr-only">Search employees</label>
                <input id="employee-search" type="search" name="search" value="{{ request('search') }}"
                    placeholder="Search by name, email or phone"
                    class="h-10 w-full max-w-sm rounded-lg border border-neutral-300 bg-white px-3 text-sm placeholder:text-neutral-400 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-neutral-950">
                <x-ui.button type="submit" variant="secondary" size="sm" icon="search">Search</x-ui.button>

                @if (request()->filled('search'))
                    <x-ui.button :href="route('employees.index')" variant="ghost" size="sm">Clear</x-ui.button>
                @endif
            </form>

            <x-ui.card :padded="false">
                <x-ui.table>
                    <x-slot:head>
                        <tr>
                            <th>Employee</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th><span class="sr-only">Actions</span></th>
                        </tr>
                    </x-slot:head>

                    @forelse ($employees as $employee)
                        <tr>
                            <td>
                                <span class="flex items-center gap-3">
                                    <x-ui.avatar :name="$employee->name" size="sm" />
                                    <span>
                                        <span class="block font-medium">{{ $employee->name }}</span>
                                        <span class="text-xs text-ink-muted">{{ $employee->email }}</span>
                                    </span>
                                </span>
                            </td>

                            <td class="font-money text-neutral-600">
                                {{ $employee->phone ?: __('Not added') }}
                            </td>

                            <td>
                                <x-ui.badge :variant="$employee->role?->name === 'admin' ? 'solid' : 'soft'">
                                    {{ $employee->role?->name ? __(ucfirst($employee->role->name)) : __('No role yet') }}
                                </x-ui.badge>
                            </td>

                            <td>
                                {{-- Toggle plus visible text, so nobody has to guess what "on" means. --}}
                                <span class="flex items-center gap-2">
                                    <x-form.status-toggle :action="route('employees.status', $employee)" :status="$employee->status" :label="'Set ' . $employee->name . ' status'" />
                                    <span
                                        class="text-sm text-neutral-600">{{ __(ucfirst((string) $employee->status)) }}</span>
                                </span>
                            </td>

                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <x-ui.button :href="route('employees.edit', $employee->id)" variant="edit" size="sm" icon="pencil"
                                        :aria-label="__('Edit') . ' ' . $employee->name">
                                        Edit
                                    </x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                @if (request()->filled('search'))
                                    <x-ui.empty-state title="No employees found"
                                        description="Nothing matches &quot;{{ request('search') }}&quot;. Check the spelling or clear the search.">
                                        <x-ui.button :href="route('employees.index')" variant="secondary" size="sm">Clear
                                            search</x-ui.button>
                                    </x-ui.empty-state>
                                @else
                                    <x-ui.empty-state title="No employees yet"
                                        description="Add your first employee so they can sign in and start working.">
                                        <x-ui.button :href="route('employees.create')" size="sm" icon="plus">Add
                                            employee</x-ui.button>
                                    </x-ui.empty-state>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </x-ui.table>

                {{ $employees->onEachSide(1)->links() }}
            </x-ui.card>
        </x-ui.tab-panel>

        <x-ui.tab-panel name="roles">
            @php
                $permissionActionLabels = [
                    'view' => 'View',
                    'create' => 'Create',
                    'update' => 'Edit',
                    'delete' => 'Delete',
                ];

                $selectedPermissionIdsByRole = $roles->mapWithKeys(function ($role) {
                    $previousPermissions = old('permissions.' . $role->id);

                    return [
                        $role->id => is_array($previousPermissions)
                            ? array_map('intval', $previousPermissions)
                            : $role->permissions->modelKeys(),
                    ];
                });
            @endphp

            <form method="POST" action="{{ route('roles.permissions.update') }}">
                @csrf
                @method('PUT')

                <x-ui.card :padded="false" title="Permission"
                    description="Tick what each role is allowed to do in each module. Nothing changes until you press Save permissions.">
                    <x-slot:actions>
                        <x-ui.button type="submit" icon="check" size="sm">Save permissions</x-ui.button>
                    </x-slot:actions>

                    <x-ui.table>
                        <x-slot:head>
                            <tr>
                                <th rowspan="2" class="align-bottom">Module</th>
                                @foreach ($roles as $role)
                                    <th colspan="{{ count($permissionActionLabels) }}"
                                        class="border-l border-neutral-200 text-center">
                                        {{ __(ucfirst($role->name)) }}
                                    </th>
                                @endforeach
                            </tr>

                            <tr>
                                @foreach ($roles as $role)
                                    @foreach ($permissionActionLabels as $actionKey => $actionLabel)
                                        <th
                                            class="text-center text-xs font-medium text-neutral-600 {{ $loop->first ? 'border-l border-neutral-200' : '' }}">
                                            {{ __($actionLabel) }}
                                        </th>
                                    @endforeach
                                @endforeach
                            </tr>
                        </x-slot:head>

                        @forelse ($permissionsByModule as $module => $permissions)
                            @php $permissionsByAction = collect($permissions)->keyBy('action'); @endphp

                            <tr>
                                <td class="font-medium">{{ __($module) }}</td>

                                @foreach ($roles as $role)
                                    @foreach ($permissionActionLabels as $actionKey => $actionLabel)
                                        @php $permission = $permissionsByAction->get($actionKey); @endphp

                                        <td
                                            class="text-center {{ $loop->first ? 'border-l border-neutral-200' : '' }}">
                                            @if ($permission)
                                                <label
                                                    class="inline-flex size-10 cursor-pointer items-center justify-center"
                                                    title="{{ __($actionLabel) }} {{ __($module) }}">
                                                    <input type="checkbox" name="permissions[{{ $role->id }}][]"
                                                        value="{{ $permission->id }}" @checked(in_array($permission->id, $selectedPermissionIdsByRole[$role->id], true))
                                                        aria-label="{{ __($actionLabel) }} {{ __($module) }} for {{ __(ucfirst($role->name)) }}"
                                                        class="size-4 rounded border-neutral-400 accent-neutral-950">
                                                </label>
                                            @else
                                                <span class="text-neutral-300"
                                                    title="{{ __('Not available for this module') }}"
                                                    aria-label="{{ __('Not available') }}">&ndash;</span>
                                            @endif
                                        </td>
                                    @endforeach
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $roles->count() * count($permissionActionLabels) + 1 }}">
                                    <x-ui.empty-state title="No permissions set up yet"
                                        description="Permissions appear here once your modules are registered. Run the permission seeder, then reload this page." />
                                </td>
                            </tr>
                        @endforelse
                    </x-ui.table>
                </x-ui.card>
            </form>
        </x-ui.tab-panel>
    </x-ui.tabs>
</x-layouts.app>
