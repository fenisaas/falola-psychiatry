@extends('admin.cms.editor')

@section('editor-fields')
    <div x-show="section === 'hero'" x-cloak data-editor-section="hero">
        @include('admin.cms.section-heading', ['section' => 'hero'])
        <div class="grid gap-3">
            <x-admin.homepage-field section="hero" field="heading" label="Headline" kind="textarea" rows="2" maxlength="150" required class="homepage-hero-headline" />
            <x-admin.homepage-field section="hero" field="description" label="Description" kind="textarea" rows="4" maxlength="1200" required class="homepage-hero-description" />
        </div>

        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Primary Button</h3>
            <div class="homepage-field-pair">
                <x-admin.homepage-field section="hero" field="primary_label" label="Button Text" maxlength="80" />
                <label class="grid min-w-0 content-start gap-1 text-[0.8125rem] font-bold">Button Link
                    <span class="homepage-control flex items-center gap-2 bg-stone-50 font-medium text-admin-muted"><x-admin.icon name="lock" class="size-4" /> {{ route('appointments', absolute: false) }}</span>
                </label>
            </div>
        </div>

        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Secondary Button</h3>
            <x-admin.homepage-field section="hero" field="secondary_visible" label="Show secondary button" kind="toggle" />
            <div class="homepage-field-pair" x-show="form.hero.secondary_visible">
                <x-admin.homepage-field section="hero" field="secondary_label" label="Button Text" maxlength="80" />
                <x-admin.homepage-field section="hero" field="secondary_route" label="Button Link" kind="select" :choices="$destinations" />
            </div>
        </div>

        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Hero Images (Carousel)</h3>
            <p class="-mt-1 text-xs leading-5 text-admin-muted">Add, reorder or remove photographs for the rotating hero banner.</p>
            <div class="homepage-hero-gallery">
                <template x-for="(slide, index) in form.hero.images" :key="index">
                    <div class="relative aspect-square min-w-0 overflow-hidden rounded-lg border border-admin-line bg-admin-workspace">
                        <img :src="media[slide.media_id]?.url" alt="" class="size-full object-cover">
                        <button type="button" :aria-label="`Image ${index + 1} options`" aria-haspopup="dialog" @click="openSlide(index)" class="absolute top-1 right-1 grid size-7 place-items-center rounded-md border border-admin-line bg-white shadow-sm hover:bg-admin-mint">
                            <x-admin.icon name="ellipsis" class="size-4 rotate-90" />
                        </button>
                        <span x-show="index === 0" class="absolute bottom-1 left-1 rounded-md bg-admin-forest px-1.5 py-0.5 text-[0.625rem] font-bold text-white">Primary</span>
                    </div>
                </template>
                <button type="button" x-show="form.hero.images.length < {{ $maxHeroImages }}" @click="pickImage('hero')" class="grid aspect-square min-w-0 content-center justify-items-center gap-1 rounded-lg border border-dashed border-admin-forest/35 bg-admin-workspace/40 px-1 text-center text-[0.6875rem] font-bold text-admin-forest hover:bg-admin-mint">
                    <x-admin.icon name="image" /> Add Image
                </button>
            </div>
            <p x-show="sectionHasErrors('hero') && Object.keys(errors).some(key => key.startsWith('content.hero.images'))" x-text="Object.entries(errors).find(([key]) => key.startsWith('content.hero.images'))?.[1]?.[0]" class="text-xs font-semibold text-red-800" x-cloak></p>
            <p class="text-xs leading-5 text-admin-muted">For best results, use photographs around 1920 × 800 px.</p>
        </div>
    </div>

    @include('admin.homepage.section-editors')
@endsection

@section('editor-dialogs')
    <dialog x-ref="slideDialog" class="admin-modal m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1.5rem)] max-w-lg overflow-y-auto rounded-2xl border border-admin-line bg-white p-5 text-admin-ink shadow-lg" aria-labelledby="homepage-slide-heading">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 id="homepage-slide-heading" class="font-serif text-2xl text-admin-deep">Hero image options</h2>
            <button type="button" aria-label="Close image options" @click="$refs.slideDialog.close()" class="grid size-10 place-items-center rounded-lg hover:bg-admin-mint"><x-admin.icon name="close" /></button>
        </div>
        <template x-if="form.hero?.images[slideIndex]">
            <div class="grid gap-3">
                <img :src="media[form.hero.images[slideIndex].media_id]?.url" alt="" class="aspect-video w-full rounded-lg object-cover">
                <div class="homepage-field-pair">
                    <label class="grid gap-1 text-sm font-bold">Image alternative text
                        <input x-model="form.hero.images[slideIndex].alt" maxlength="250" class="homepage-control">
                    </label>
                    <label class="grid gap-1 text-sm font-bold">Image positioning
                        <select x-model="form.hero.images[slideIndex].position" class="homepage-control">
                            @foreach ($positions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-admin.button variant="outline" @click="moveSlide(0)" x-bind:disabled="slideIndex === 0">Set as primary</x-admin.button>
                    <x-admin.button variant="outline" @click="moveSlide(slideIndex - 1)" x-bind:disabled="slideIndex === 0">Move earlier</x-admin.button>
                    <x-admin.button variant="outline" @click="moveSlide(slideIndex + 1)" x-bind:disabled="slideIndex === form.hero.images.length - 1">Move later</x-admin.button>
                    <x-admin.button variant="outline" @click="replaceSlide()">Replace image</x-admin.button>
                    <x-admin.button variant="outline" @click="removeSlide()" class="text-red-800">Remove image</x-admin.button>
                </div>
            </div>
        </template>
    </dialog>
@endsection
