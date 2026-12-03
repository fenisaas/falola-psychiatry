@props(['title' => null, 'description' => null])

<section {{ $attributes->class('admin-card') }}>
    @if ($title || isset($action))
        <div class="mb-4 flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
            @if ($title)
                <div class="min-w-0">
                    <h2 class="font-serif text-[1.6rem] leading-tight tracking-[-.025em] text-admin-deep">{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-0.5 text-sm leading-5 text-admin-muted">{{ $description }}</p>
                    @endif
                </div>
            @endif
            {{ $action ?? '' }}
        </div>
    @endif
    {{ $slot }}
</section>
