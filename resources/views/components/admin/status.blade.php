@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex w-fit items-center rounded-full px-2.5 py-1 text-xs leading-none font-semibold text-nowrap',
    'bg-admin-mint text-admin-deep' => $tone === 'success',
    'bg-amber-50 text-amber-900' => $tone === 'pending',
    'bg-stone-100 text-admin-muted' => $tone === 'neutral',
]) }}>{{ $slot }}</span>
