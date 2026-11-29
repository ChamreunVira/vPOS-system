@props(['action', 'status', 'label'])

<form method="POST" action="{{ $action }}" class="inline-flex justify-center">
    @csrf
    @method('PATCH')
    <input type="hidden" name="status" value="inactive">
    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-neutral-700">
        <span class="relative inline-flex shrink-0">
            <input type="checkbox" name="status" value="active" @checked($status === 'active')
                onchange="this.form.requestSubmit()" role="switch" aria-label="{{ $label }}"
                class="peer sr-only">
            <span aria-hidden="true"
                class="h-6 w-11 rounded-full bg-neutral-300 transition peer-checked:bg-emerald-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-neutral-900"></span>
            <span aria-hidden="true"
                class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
        </span>
        <span>{{ $status === 'active' ? 'Active' : 'Inactive' }}</span>
    </label>
</form>
