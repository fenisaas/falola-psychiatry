@props(['title', 'description' => null])

<div {{ $attributes->class('mb-4 flex flex-wrap items-center justify-between gap-x-5 gap-y-3') }}>
    <div class="min-w-0">
        <h1 class="break-words font-serif text-[1.9rem] leading-[1.05] tracking-[-.025em] text-admin-deep sm:text-[2.2rem]">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1.5 text-sm leading-6 text-admin-muted sm:text-base">{{ $description }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
