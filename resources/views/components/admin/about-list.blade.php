@props(['section', 'field', 'title', 'itemLabel', 'fields', 'blank', 'limit'])

@php
    $model = 'form.'.$section.'.'.$field;
    $path = 'content.'.$section.'.'.$field;
    $summary = array_key_first($fields);
@endphp

<div class="homepage-field-group" data-about-list>
    <h3 class="text-sm font-bold">{{ $title }}</h3>
    <p x-show="errors['{{ $path }}']" x-text="errors['{{ $path }}']?.[0]" class="text-xs font-semibold text-red-800"></p>

    <template x-for="(item, index) in {{ $model }}" :key="index">
        <details class="rounded-lg border border-admin-line bg-white" :open="index === 0 || Object.keys(errors).some(key => key.startsWith('{{ $path }}.' + index + '.'))">
            <summary class="cursor-pointer rounded-lg px-3 py-2.5 text-sm font-bold text-admin-forest hover:bg-admin-mint">
                <span class="break-words" x-text="item.{{ $summary }}?.trim() ? item.{{ $summary }}.trim().slice(0, 75) : '{{ $itemLabel }} ' + (index + 1)"></span>
            </summary>
            <div class="grid gap-3 border-t border-admin-line px-3 py-3">
                <p x-show="errors['{{ $path }}.' + index]" x-text="errors['{{ $path }}.' + index]?.[0]" class="text-xs font-semibold text-red-800"></p>

                @foreach ($fields as $name => [$label, $kind, $options])
                    @php
                        $id = 'about-'.$section.'-'.$field.'-'.$name;
                        $error = "errors['".$path.".' + index + '.".$name."']";
                    @endphp

                    <label class="grid gap-1 text-[0.8125rem] font-bold">
                        {{ $label }}
                        @if ($kind === 'textarea')
                            <textarea x-model="item.{{ $name }}" rows="5" maxlength="{{ $options }}" :aria-invalid="Boolean({{ $error }})" :aria-describedby="'{{ $id }}-' + index" class="homepage-control"></textarea>
                        @elseif ($kind === 'select')
                            <select x-model="item.{{ $name }}" :aria-invalid="Boolean({{ $error }})" :aria-describedby="'{{ $id }}-' + index" class="homepage-control">
                                @foreach ($options as $value => $choice)
                                    <option value="{{ $value }}">{{ $choice }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="{{ $kind }}" x-model="item.{{ $name }}" maxlength="{{ $options }}" :aria-invalid="Boolean({{ $error }})" :aria-describedby="'{{ $id }}-' + index" class="homepage-control">
                        @endif
                        <span :id="'{{ $id }}-' + index" x-show="{{ $error }}" x-text="{{ $error }}?.[0]" class="text-xs font-semibold text-red-800"></span>
                    </label>
                @endforeach

                <div class="flex flex-wrap gap-2">
                    <x-admin.button variant="outline" @click="moveListItem({{ $model }}, index, index - 1)" x-bind:disabled="index === 0">Move earlier</x-admin.button>
                    <x-admin.button variant="outline" @click="moveListItem({{ $model }}, index, index + 1)" x-bind:disabled="index === {{ $model }}.length - 1">Move later</x-admin.button>
                    <x-admin.button variant="outline" @click="{{ $model }}.splice(index, 1)" class="text-red-800">Remove</x-admin.button>
                </div>
            </div>
        </details>
    </template>

    <div>
        <x-admin.button
            variant="outline"
            data-blank="{{ json_encode($blank, JSON_THROW_ON_ERROR) }}"
            @click="addListItem({{ $model }}, $el)"
            x-bind:disabled="{{ $model }}.length >= {{ $limit }}"
        >
            <x-admin.icon name="plus" class="size-4" /> Add {{ strtolower($itemLabel) }}
        </x-admin.button>
    </div>
</div>
