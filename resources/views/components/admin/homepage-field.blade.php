@props(['section', 'field', 'label', 'kind' => 'text', 'hint' => null, 'choices' => [], 'required' => false])

@php
    $path = 'content.'.$section.'.'.$field;
    $model = 'form'.implode('', array_map(fn (string $key): string => '['.json_encode($key, JSON_THROW_ON_ERROR).']', explode('.', $section.'.'.$field)));
    $id = 'homepage-field-'.$section.'-'.str_replace('.', '-', $field);
    $control = $attributes->class(['homepage-control'])->merge(['id' => $id]);
@endphp

<div class="grid min-w-0 gap-1">
    @if ($kind === 'toggle')
        <div class="flex min-h-8 items-center justify-between gap-3">
            <label for="{{ $id }}" class="text-sm font-bold">{{ $label }}</label>
            <button
                type="button"
                id="{{ $id }}"
                role="switch"
                :aria-checked="Boolean({{ $model }}).toString()"
                @click="{{ $model }} = !{{ $model }}"
                class="homepage-toggle"
            ><span></span></button>
        </div>
    @else
        <label for="{{ $id }}" class="text-[0.8125rem] font-bold">{{ $label }} @if ($required)<span aria-hidden="true" class="text-red-700">*</span>@endif</label>

        @if ($kind === 'textarea')
            <textarea x-model="{{ $model }}" :aria-invalid="Boolean(errors['{{ $path }}'])" aria-describedby="{{ $id }}-hint {{ $id }}-error" {{ $control }}></textarea>
        @elseif ($kind === 'select')
            <select x-model="{{ $model }}" :aria-invalid="Boolean(errors['{{ $path }}'])" aria-describedby="{{ $id }}-hint {{ $id }}-error" {{ $control }}>
                @foreach ($choices as $value => $name)
                    <option value="{{ $value }}">{{ $name }}</option>
                @endforeach
            </select>
        @elseif ($kind === 'number')
            <input type="number" x-model.number="{{ $model }}" :aria-invalid="Boolean(errors['{{ $path }}'])" aria-describedby="{{ $id }}-hint {{ $id }}-error" {{ $control }}>
        @else
            <input type="{{ $kind === 'time' ? 'time' : 'text' }}" x-model="{{ $model }}" :aria-invalid="Boolean(errors['{{ $path }}'])" aria-describedby="{{ $id }}-hint {{ $id }}-error" {{ $control }}>
        @endif
    @endif

    <p id="{{ $id }}-hint" @if (! $hint) hidden @endif class="text-xs leading-5 text-admin-muted">{{ $hint }}</p>
    <p id="{{ $id }}-error" x-show="errors['{{ $path }}']" x-text="errors['{{ $path }}']?.[0]" class="text-xs font-semibold text-red-800" x-cloak></p>
</div>
