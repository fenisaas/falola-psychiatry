@props(['section', 'title', 'description', 'positionable' => false, 'decorative' => false])

<div class="homepage-field-group" data-cms-image>
    <h3 class="text-sm font-bold">{{ $title }}</h3>
    <p class="-mt-1 text-xs leading-5 text-admin-muted">{{ $description }}</p>

    <div x-show="form.{{ $section }}.image" class="aspect-[2.6] overflow-hidden rounded-lg border border-admin-line bg-admin-workspace">
        <img
            :src="media[form.{{ $section }}.image?.media_id]?.url"
            alt=""
            @if ($positionable)
                :style="{ objectPosition: form.{{ $section }}.position_x + '% ' + form.{{ $section }}.position_y + '%' }"
            @endif
            class="size-full {{ $positionable ? 'object-cover' : 'object-contain' }}"
        >
    </div>

    <div class="homepage-field-pair">
        <x-admin.button variant="outline" @click="pickImage('{{ $section }}')" aria-haspopup="dialog">
            <x-admin.icon name="image" class="size-4" />
            <span x-text="form.{{ $section }}.image ? 'Replace Image' : 'Choose Image'"></span>
        </x-admin.button>
        @unless ($decorative)
            <x-admin.button variant="outline" x-show="form.{{ $section }}.image" @click="$el.closest('[data-cms-image]').querySelector('input').focus()">
                <x-admin.icon name="pencil" class="size-4" /> Edit Alt Text
            </x-admin.button>
        @endunless
    </div>

    <p x-show="errors['content.{{ $section }}.image'] || errors['content.{{ $section }}.image.media_id']" x-text="(errors['content.{{ $section }}.image'] || errors['content.{{ $section }}.image.media_id'])?.[0]" class="text-xs font-semibold text-red-800"></p>

    @unless ($decorative)
        <template x-if="form.{{ $section }}.image">
            <x-admin.homepage-field :$section field="image.alt" label="Image Alt Text" maxlength="250" required />
        </template>
    @endunless

    @if ($positionable)
        <div class="homepage-field-pair">
            <x-admin.homepage-field :$section field="position_x" label="Horizontal focus (%)" kind="number" min="0" max="100" />
            <x-admin.homepage-field :$section field="position_y" label="Vertical focus (%)" kind="number" min="0" max="100" />
        </div>
    @endif
</div>
