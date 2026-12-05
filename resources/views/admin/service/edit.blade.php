@extends('admin.cms.editor')

@section('editor-navigation')
    <div class="shrink-0 border-b border-admin-line pb-3">
        <h2 id="homepage-sections-heading" class="font-serif text-[1.35rem] tracking-tight text-admin-deep">All Services ({{ count($serviceNavigation) }})</h2>
        <label class="relative mt-3 block">
            <span class="sr-only">Search services</span>
            <x-admin.icon name="search" class="pointer-events-none absolute top-2.5 left-2.5 size-4 text-admin-muted" />
            <input type="search" x-model="serviceQuery" placeholder="Search services…" maxlength="80" class="homepage-control bg-stone-50/70 pl-8">
        </label>
    </div>
    <nav class="homepage-panel-scroll mt-2 grid content-start gap-1" aria-label="Individual services">
        @foreach ($serviceNavigation as $slug => $service)
            <a href="{{ $service['url'] }}" @if ($slug === $serviceSlug) aria-current="page" @endif
                @click="switchService($event, $el.href)" x-show="matchesService($el.dataset.name)"
                data-name="{{ $service['name'] }}" class="individual-service-link">
                <img src="{{ $service['thumbnail'] }}" alt="" class="aspect-[2] w-[3.8rem] shrink-0 rounded-md bg-admin-workspace object-cover">
                <span class="grid min-w-0 flex-1 gap-0.5">
                    <span class="font-semibold wrap-break-word text-admin-ink">{{ $service['name'] }}</span>
                    <span class="text-[0.625rem] font-semibold text-admin-muted">{{ $service['status'] }}</span>
                </span>
                @if ($slug === $serviceSlug)
                    <x-admin.icon name="check" class="size-4 shrink-0 text-admin-forest" />
                @endif
            </a>
        @endforeach
        <p x-show="serviceQuery.trim() && !visibleServices()" x-cloak role="status" class="p-2 text-xs text-admin-muted">No matching services.</p>
    </nav>
@endsection

@section('editor-mobile-navigation')
    <div class="homepage-section-select">
        <label for="individual-service-select" class="text-xs font-bold">Individual service</label>
        <select id="individual-service-select" class="homepage-control" @change="switchService($event, $event.target.value)" data-current="{{ $serviceNavigation[$serviceSlug]['url'] }}">
            @foreach ($serviceNavigation as $slug => $service)
                <option value="{{ $service['url'] }}" @selected($slug === $serviceSlug)>{{ $service['name'] }} · {{ $service['status'] }}</option>
            @endforeach
        </select>
    </div>
@endsection

@section('editor-tabs')
    <nav class="individual-editor-tabs" aria-label="Service editor panels">
        @foreach (['content' => ['Content', 'pencil'], 'media' => ['Media & Images', 'image'], 'settings' => ['SEO & Settings', 'settings'], 'history' => ['Revision History', 'history']] as $id => [$label, $icon])
            <button type="button" :aria-pressed="String(workspace === '{{ $id }}')" aria-controls="service-editor-{{ $id }}" @click="setWorkspace('{{ $id }}')">
                <x-admin.icon :name="$icon" class="size-4 shrink-0" /> {{ $label }}
            </button>
        @endforeach
    </nav>
@endsection

@section('editor-fields')
    <div id="service-editor-content" x-show="workspace === 'content'" class="grid gap-3" x-cloak>
        <section class="individual-editor-section" data-editor-section="hero">
            <h2 class="individual-editor-heading">Service Information</h2>
            <x-admin.homepage-field section="hero" field="name" label="Service Title" maxlength="100" hint="Publishing changes this title on the Homepage, Services Overview and this page." required />
            <x-admin.homepage-field section="hero" field="summary" label="Service Introduction" kind="textarea" rows="4" maxlength="1600" required />
        </section>

        <div class="grid gap-1.5">
            <h2 class="individual-editor-heading">Content Sections</h2>
            @foreach (['overview', 'concerns', 'care', 'help', 'appointment', 'education', 'closing'] as $key)
                <details class="individual-editor-details" data-editor-section="{{ $key }}">
                    <summary @click="section = '{{ $key }}'">
                        <span>{{ $sections[$key][0] }}</span>
                        <span x-show="sectionHasErrors('{{ $key }}')" x-cloak class="text-xs font-semibold text-red-800">Review fields</span>
                        <x-admin.icon name="chevron" class="ml-auto size-4 shrink-0" />
                    </summary>
                    <div class="grid gap-3 border-t border-admin-line p-3">
                        <x-admin.homepage-field :section="$key" field="heading" label="Heading" maxlength="180" required />
                        <x-admin.homepage-field :section="$key" field="body" label="Text" kind="textarea" rows="4" maxlength="5000" required />
                        @if ($key === 'concerns')
                            <div class="grid gap-2">
                                <h3 class="text-sm font-bold">Concerns list</h3>
                                <template x-for="(item, index) in form.concerns.items" :key="index">
                                    <div class="grid gap-1.5">
                                        <input class="homepage-control" type="text" x-model="form.concerns.items[index]" maxlength="300" :aria-label="'Concern ' + (index + 1)" :aria-invalid="Boolean(errors['content.concerns.items.' + index])">
                                        <p class="text-xs text-red-800" x-text="errors['content.concerns.items.' + index]?.[0]"></p>
                                        <div class="flex flex-wrap gap-2 text-xs font-semibold text-admin-forest">
                                            <button type="button" @click="moveConcern(index, -1)" :disabled="index === 0" class="homepage-preview-action">Move up</button>
                                            <button type="button" @click="moveConcern(index, 1)" :disabled="index === form.concerns.items.length - 1" class="homepage-preview-action">Move down</button>
                                            <button type="button" @click="form.concerns.items.splice(index, 1)" class="homepage-preview-action">Remove</button>
                                        </div>
                                    </div>
                                </template>
                                <p x-text="errors['content.concerns.items']?.[0]" class="text-xs text-red-800"></p>
                                <x-admin.button variant="outline" @click="form.concerns.items.push('')" x-bind:disabled="form.concerns.items.length >= 16" class="w-fit">
                                    <x-admin.icon name="plus" class="size-4" /> Add list item
                                </x-admin.button>
                            </div>
                        @elseif ($key === 'help' && $hasCrisisNote)
                            <x-admin.homepage-field section="help" field="note" label="Existing urgent support note" kind="textarea" rows="3" maxlength="1600" required />
                        @elseif (in_array($key, ['appointment', 'closing'], true))
                            <x-admin.homepage-field :section="$key" field="primary_label" label="Appointment button text" maxlength="80" :hint="'Opens '.route('appointments', absolute: false).'.'" required />
                            <x-admin.homepage-field :section="$key" field="secondary_label" label="Contact button text" maxlength="80" :hint="'Opens '.route('contact', absolute: false).'.'" required />
                        @elseif ($key === 'education')
                            <template x-for="(source, index) in form.education.sources" :key="index">
                                <div class="grid gap-2 rounded-lg border border-admin-line p-3">
                                    <label class="grid gap-1 text-xs font-bold">Source label
                                        <input type="text" class="homepage-control" x-model="source.label" maxlength="200" :aria-invalid="Boolean(errors['content.education.sources.' + index + '.label'])">
                                        <span class="text-red-800" x-text="errors['content.education.sources.' + index + '.label']?.[0]"></span>
                                    </label>
                                    <label class="grid gap-1 text-xs font-bold">Approved source
                                        <select class="homepage-control" x-model="source.url" :aria-invalid="Boolean(errors['content.education.sources.' + index + '.url'])">
                                            @foreach ($approvedSources as $source)
                                                <option value="{{ $source['url'] }}">{{ $source['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <span class="text-red-800" x-text="errors['content.education.sources.' + index + '.url']?.[0]"></span>
                                    </label>
                                </div>
                            </template>
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
    </div>

    <div id="service-editor-media" x-show="workspace === 'media'" class="grid gap-3" x-cloak>
        <section class="individual-editor-section" data-editor-section="hero">
            <x-admin.cms-image section="hero" title="Service Hero Image" description="Appears on this individual service page. Adjust the horizontal and vertical focus to control the crop." positionable />
        </section>

        <section class="individual-editor-section" data-editor-section="listing">
            <div x-show="!form.listing.image" class="grid gap-2">
                <img src="{{ $defaultThumbnail }}" alt="Bundled service listing thumbnail" class="aspect-[2.6] w-full rounded-lg object-cover">
                <p class="text-xs text-admin-muted">The bundled thumbnail uses the listing alt text in Services Overview.</p>
            </div>
            <x-admin.cms-image section="listing" title="Shared Listing Thumbnail" description="Publishing a replacement updates this service’s thumbnail on the Homepage and Services Overview. The service hero is edited separately." />
            <x-admin.button variant="outline" x-show="form.listing.image" @click="form.listing.image = null" class="w-fit">Use Bundled Thumbnail</x-admin.button>
        </section>
    </div>

    <div id="service-editor-settings" x-show="workspace === 'settings'" x-cloak>
        <section class="individual-editor-section" data-editor-section="seo">
            <h2 class="individual-editor-heading">Search Appearance</h2>
            <x-admin.homepage-field section="seo" field="title" label="SEO Page Title" maxlength="120" required />
            <x-admin.homepage-field section="seo" field="description" label="Meta Description" kind="textarea" rows="4" maxlength="320" required />
            <label class="grid gap-1 text-sm font-bold">Public URL
                <input class="homepage-control bg-stone-50 text-admin-muted" value="{{ route('services.show', $routeParameters) }}" readonly>
            </label>
        </section>
    </div>

    <div id="service-editor-history" x-show="workspace === 'history'" x-cloak>
        <section class="individual-editor-section">
            <h2 class="individual-editor-heading">Revision History</h2>
            @foreach ($history as $entry)
                @php($previewUrl = route('admin.service.preview', $routeParameters + ['revision' => $entry->id], absolute: false))
                <article class="grid gap-2 border-t border-admin-line py-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-admin-deep">Revision {{ $entry->number }}</h3>
                        <span class="rounded-full bg-admin-mint px-2.5 py-1 text-xs font-semibold capitalize text-admin-forest">{{ $entry->status }}</span>
                    </div>
                    <p class="text-xs leading-5 text-admin-muted">
                        {{ $entry->creator?->name ?? ($entry->number === 1 ? 'Approved website import' : 'Author unavailable') }} ·
                        {{ $entry->created_at->copy()->timezone(config('admin.timezone'))->format('M j, Y, g:i a') }}
                    </p>
                    @if ($entry->published_at)
                        <p class="text-xs text-admin-muted">Published {{ $entry->published_at->copy()->timezone(config('admin.timezone'))->format('M j, Y, g:i a') }}</p>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <x-admin.button variant="outline" data-preview-url="{{ $previewUrl }}" data-revision="{{ $entry->number }}" @click="previewHistory($el.dataset.previewUrl, Number($el.dataset.revision))" class="min-h-8 py-1.5 text-xs">Preview</x-admin.button>
                        <x-admin.button variant="outline" :href="$previewUrl" target="_blank" rel="noopener noreferrer" class="min-h-8 py-1.5 text-xs">Open Revision</x-admin.button>
                        <form method="POST" action="{{ route('admin.service.restore', $routeParameters + ['revision' => $entry->id]) }}" @submit="confirmRestore($event)">
                            @csrf
                            <input type="hidden" name="version" :value="version">
                            <x-admin.button type="submit" variant="outline" class="min-h-8 py-1.5 text-xs">Restore as Draft</x-admin.button>
                        </form>
                    </div>
                </article>
            @endforeach
            {{ $history->links() }}
        </section>
    </div>
@endsection
