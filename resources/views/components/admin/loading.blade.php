@props(['label' => 'Loading'])

<div role="status" {{ $attributes->class('flex items-center justify-center gap-2 text-sm font-semibold text-admin-muted') }}>
    <span class="size-4 rounded-full border-2 border-admin-forest/25 border-t-admin-forest motion-safe:animate-spin" aria-hidden="true"></span>
    {{ $label }}
</div>
