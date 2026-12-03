@props(['id', 'title', 'label', 'form'])

<x-admin.modal :$id :$title>
    <x-slot:trigger>
        <x-admin.button
            variant="outline"
            :data-confirm-form="$form"
            @click="if (document.getElementById($el.dataset.confirmForm).reportValidity()) $refs.modal.showModal()"
            aria-haspopup="dialog"
            :aria-controls="$id"
        >{{ $label }}</x-admin.button>
    </x-slot:trigger>

    <div class="text-sm leading-6 text-admin-muted">{{ $slot }}</div>
    <div class="mt-4 flex flex-wrap justify-end gap-2">
        <x-admin.button variant="outline" @click="$refs.modal.close()" autofocus>Cancel</x-admin.button>
        <x-admin.button type="submit" variant="danger" :$form @click="$refs.modal.close()">{{ $label }}</x-admin.button>
    </div>
</x-admin.modal>
