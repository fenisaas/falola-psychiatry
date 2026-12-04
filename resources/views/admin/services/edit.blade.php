@extends('admin.cms.editor')

@section('editor-fields')
    @foreach (['introduction', 'telepsychiatry', 'appointment'] as $key)
        <div x-show="section === '{{ $key }}'" x-cloak data-editor-section="{{ $key }}">
            @include('admin.cms.section-heading', ['section' => $key])

            <div class="grid gap-3">
                @if ($key !== 'introduction')
                    <x-admin.homepage-field :section="$key" field="visible" label="Show this section" kind="toggle" />
                @endif
                <x-admin.homepage-field :section="$key" field="heading" label="Heading" maxlength="180" :required="$key === 'introduction'" />
                <x-admin.homepage-field :section="$key" field="description" label="Description" kind="textarea" rows="4" maxlength="1600" :required="$key === 'introduction'" />
            </div>

            @switch($key)
                @case('introduction')
                    <x-admin.cms-image :section="$key" title="Hero Photograph" description="Shown beside the introduction." positionable />
                    @break
                @case('telepsychiatry')
                    <x-admin.cms-image :section="$key" title="Telepsychiatry Photograph" description="Shown beside the virtual care information." positionable />
                    @break
                @default
                    <x-admin.cms-image :section="$key" title="Background Photograph" description="Decorative image behind the appointment section." positionable decorative />
            @endswitch

            <div class="homepage-field-group">
                <h3 class="text-sm font-bold">Buttons</h3>
                @if ($key === 'telepsychiatry')
                    <x-admin.homepage-field :section="$key" field="primary_label" label="Telepsychiatry button text" maxlength="80" hint="Opens the Telepsychiatry page." />
                @else
                    <x-admin.homepage-field :section="$key" field="primary_label" label="Appointment button text" maxlength="80" hint="Opens the practice’s appointment page." />
                    <x-admin.homepage-field :section="$key" field="secondary_label" label="Secondary button text" maxlength="80" :hint="$key === 'introduction' ? 'Opens About the Practice.' : 'Opens the Contact page.'" />
                @endif
            </div>
        </div>
    @endforeach

    <div x-show="section === 'listing'" x-cloak data-editor-section="listing" x-data="{ names: JSON.parse($el.dataset.names) }" data-names="{{ json_encode($serviceNames, JSON_THROW_ON_ERROR) }}">
        @include('admin.cms.section-heading', ['section' => 'listing'])
        <div class="grid gap-3">
            <x-admin.homepage-field section="listing" field="heading" label="Heading" maxlength="180" required />
            <x-admin.homepage-field section="listing" field="description" label="Description" kind="textarea" rows="4" maxlength="1600" required />
        </div>

        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Service Order and Card Details</h3>
            <p class="text-xs leading-5 text-admin-muted">The published order applies to Services and the homepage. Summaries and image descriptions appear on the Services overview.</p>
            <p role="status" class="sr-only" x-text="orderMessage"></p>
            <p x-show="errors['content.listing.order']" x-text="errors['content.listing.order']?.[0]" class="text-xs font-semibold text-red-800"></p>

            <template x-for="(slug, index) in form.listing.order" :key="slug">
                <div class="grid grid-cols-[3.75rem_minmax(0,1fr)] items-start gap-2">
                    <select class="homepage-control px-2" :aria-label="'Display order for ' + names[slug]" :value="index + 1" @change="moveService(slug, Number($event.target.value) - 1, names[slug])">
                        @foreach ($serviceNames as $name)
                            <option value="{{ $loop->iteration }}" :selected="index === {{ $loop->index }}">{{ $loop->iteration }}</option>
                        @endforeach
                    </select>
                    <details
                        class="min-w-0 rounded-lg border border-admin-line bg-white"
                        :id="'service-' + slug"
                        :open="selectedService === slug || Object.keys(errors).some(key => key.startsWith('content.listing.metadata.' + slug + '.'))"
                    >
                        <summary class="cursor-pointer rounded-lg px-3 py-2.5 text-sm font-bold text-admin-forest hover:bg-admin-mint" x-text="names[slug]"></summary>
                        <div class="grid gap-3 border-t border-admin-line p-3">
                            <label class="grid gap-1 text-[0.8125rem] font-bold">
                                Card summary
                                <textarea
                                    x-model="form.listing.metadata[slug].summary" rows="4" maxlength="500" class="homepage-control"
                                    :aria-invalid="Boolean(errors['content.listing.metadata.' + slug + '.summary'])"
                                    :aria-describedby="'service-summary-' + slug"
                                ></textarea>
                                <span :id="'service-summary-' + slug" x-text="errors['content.listing.metadata.' + slug + '.summary']?.[0]" class="text-xs font-semibold text-red-800"></span>
                            </label>
                            <label class="grid gap-1 text-[0.8125rem] font-bold">
                                Image alternative text
                                <input
                                    x-model="form.listing.metadata[slug].alt" maxlength="250" class="homepage-control"
                                    :aria-invalid="Boolean(errors['content.listing.metadata.' + slug + '.alt'])"
                                    :aria-describedby="'service-alt-' + slug"
                                >
                                <span :id="'service-alt-' + slug" x-text="errors['content.listing.metadata.' + slug + '.alt']?.[0]" class="text-xs font-semibold text-red-800"></span>
                            </label>
                        </div>
                    </details>
                </div>
            </template>
        </div>
    </div>
@endsection
