@props([
    'light' => false,
    'compact' => false,
    'settings',
])

@php($logo = $settings[$compact ? 'header_logo' : 'footer_logo'])

<a
    href="{{ route('home') }}"
    aria-label="{{ $settings['name'] }} home"
    {{ $attributes->class([
        'brand-lockup',
        'brand-lockup-header' => $compact,
        'brand-lockup-light' => $light,
    ]) }}
>
    @if ($logo)
        <img
            class="brand-lockup-image"
            src="{{ $logo['url'] }}"
            alt="{{ $logo['alt'] }}"
            @if ($logo['width'] && $logo['height']) width="{{ $logo['width'] }}" height="{{ $logo['height'] }}" @endif
        >
    @else
        <span class="max-w-52 font-serif text-lg leading-tight wrap-anywhere">{{ $settings['name'] }}</span>
    @endif
</a>
