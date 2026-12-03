@props(['id', 'title'])

<div x-data>
    {{ $trigger }}
    <dialog
        x-ref="modal"
        id="{{ $id }}"
        aria-labelledby="{{ $id }}-title"
        class="admin-modal m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-admin-line bg-white p-5 text-admin-ink shadow-lg"
        @click.self="$el.close()"
    >
        <h2 id="{{ $id }}-title" class="mb-3 font-serif text-2xl text-admin-deep">{{ $title }}</h2>
        {{ $slot }}
    </dialog>
</div>
