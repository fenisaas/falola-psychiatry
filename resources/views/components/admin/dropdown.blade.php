@props(['label'])

<details
    {{ $attributes->class('relative') }}
    x-data
    @click.outside="if ($el.open) $el.open = false"
    @keydown.escape.stop.prevent="if ($el.open) { $el.open = false; $el.querySelector('summary').focus() }"
>
    <summary aria-label="{{ $label }}" {{ $trigger->attributes->class('flex min-h-10 cursor-pointer items-center gap-2 rounded-lg text-admin-ink') }}>
        {{ $trigger }}
    </summary>
    <div class="absolute top-full right-0 z-30 mt-2 w-60 max-w-[calc(100vw-2rem)] rounded-xl border border-admin-line bg-white p-2 text-sm text-admin-ink shadow-lg">
        {{ $slot }}
    </div>
</details>
