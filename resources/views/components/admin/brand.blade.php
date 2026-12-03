@props(['light' => false])

<img
    src="{{ asset('images/home/logo-mark-transparent.png') }}"
    alt="Falola Psychiatry Practice"
    width="100"
    height="100"
    {{ $attributes->class(['size-24 object-contain', 'admin-sidebar-brand' => $light]) }}
>
