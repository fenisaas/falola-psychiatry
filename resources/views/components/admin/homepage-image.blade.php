@props(['section', 'label'])

<div class="grid gap-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm font-bold">{{ $label }}</p>
        <x-admin.button variant="outline" icon="image" @click="pickImage('{{ $section }}')" x-text="form.{{ $section }}.image ? 'Replace image' : 'Choose image'">Choose image</x-admin.button>
    </div>

    <template x-if="form.{{ $section }}.image">
        <div class="grid gap-3">
            <figure class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-3 rounded-xl border border-admin-line bg-stone-50 p-2.5">
                <img :src="media[form.{{ $section }}.image.media_id]?.url" alt="" class="aspect-[3/2] w-full rounded-lg object-cover">
                <figcaption class="min-w-0">
                    <p x-text="media[form.{{ $section }}.image.media_id]?.name" class="text-sm font-semibold break-all"></p>
                    <p x-text="imageDetails(media[form.{{ $section }}.image.media_id])" class="mt-1 text-xs text-admin-muted"></p>
                </figcaption>
            </figure>
            <x-admin.homepage-field :$section field="image.alt" label="Image alternative text" maxlength="250" />
        </div>
    </template>
    <p x-show="errors['content.{{ $section }}.image']" x-text="errors['content.{{ $section }}.image']?.[0]" class="text-xs font-semibold text-red-800" x-cloak></p>
</div>
