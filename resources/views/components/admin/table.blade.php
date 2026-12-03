@props(['caption'])

<div {{ $attributes->class('overflow-x-auto') }} role="region" aria-label="{{ $caption }}" tabindex="0">
    <table class="w-full min-w-[38rem] border-collapse text-left text-sm">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead class="border-b border-admin-line bg-admin-workspace/70 text-xs font-bold tracking-wide text-admin-muted uppercase">
            {{ $head }}
        </thead>
        <tbody class="divide-y divide-admin-line">
            {{ $slot }}
        </tbody>
    </table>
</div>
