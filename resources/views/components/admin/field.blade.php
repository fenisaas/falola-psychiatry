@props(['name', 'label', 'type' => 'text', 'id' => null, 'value' => null, 'hint' => null, 'element' => 'input', 'bag' => 'default'])

@php
    $id ??= $name;
    $current = $type === 'password' ? '' : old($name, $value);
    $error = $errors->getBag($bag)->first($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
    $control = $attributes->class([
        'min-h-11 w-full rounded-lg border bg-white px-3 py-2 text-sm text-admin-ink placeholder:text-admin-muted',
        'border-admin-line' => !$error,
        'border-red-600' => $error,
    ])->merge([
        'id' => $id,
        'name' => $name,
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ]);
@endphp

<div class="grid min-w-0 gap-1.5">
    <label class="text-sm font-bold" for="{{ $id }}">{{ $label }}</label>
    @if ($element === 'select')
        <select {{ $control }}>{{ $slot }}</select>
    @else
        <input type="{{ $type }}" value="{{ is_scalar($current) ? $current : '' }}" {{ $control }}>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs leading-5 text-admin-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm font-semibold text-red-800">{{ $error }}</p>
    @endif
</div>
