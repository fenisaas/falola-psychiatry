@props(['items'])

<nav {{ $attributes->class('mb-3 text-xs font-semibold text-admin-muted') }} aria-label="Breadcrumbs">
    <ol class="flex flex-wrap items-center gap-2">
        <li><a href="{{ route('admin.dashboard') }}" class="text-admin-forest hover:underline">Dashboard</a></li>
        @foreach ($items as $item)
            <li class="flex items-center gap-2">
                <x-admin.icon name="chevron-right" class="size-3" />
                @if (isset($item['href']))
                    <a href="{{ $item['href'] }}" class="text-admin-forest hover:underline">{{ $item['label'] }}</a>
                @else
                    <span aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
