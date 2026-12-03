@props(['title', 'description', 'icon' => 'history'])

<div {{ $attributes->class('grid min-h-36 justify-items-center content-center gap-2 rounded-xl border border-dashed border-admin-line bg-stone-50/40 p-5 text-center') }}>
    <span class="admin-icon-tile"><x-admin.icon :name="$icon" /></span>
    <p class="text-sm font-bold">{{ $title }}</p>
    <p class="max-w-xs text-sm leading-5 text-admin-muted">{{ $description }}</p>
    {{ $slot }}
</div>
