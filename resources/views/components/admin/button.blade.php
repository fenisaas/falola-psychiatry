@props(['variant' => 'primary', 'href' => null, 'type' => 'button', 'icon' => null])

@php
    $tag = $href ? 'a' : 'button';
    $variantClass = match ($variant) {
        'outline' => 'border-admin-line bg-white text-admin-forest hover:bg-admin-mint',
        'danger' => 'border-red-700 bg-red-700 text-white hover:bg-red-800',
        default => 'border-admin-forest bg-admin-forest text-white hover:bg-admin-deep',
    };
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    {{ $attributes->class(['inline-flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-bold leading-tight transition-colors disabled:cursor-not-allowed disabled:opacity-60', $variantClass]) }}
>
    {{ $slot }}
    @if ($icon)
        <x-admin.icon :name="$icon" class="size-4" />
    @endif
</{{ $tag }}>
