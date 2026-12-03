@props(['tone' => 'info'])

<div
    role="{{ $tone === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class(['flex items-start gap-2.5 rounded-lg border px-3.5 py-3 text-sm leading-5',
        'border-emerald-200 bg-admin-mint text-admin-deep' => $tone === 'success',
        'border-red-200 bg-red-50 text-red-900' => $tone === 'error',
        'border-admin-line bg-stone-50 text-admin-muted' => $tone === 'info',
    ]) }}
>
    <x-admin.icon :name="$tone === 'success' ? 'check' : 'alert'" class="size-4" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
