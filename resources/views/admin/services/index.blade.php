@extends('admin.layout')

@section('title', 'Services Management')

@section('content')
    <div class="services-management" x-data="servicesEditor" data-state="{{ json_encode($managementState, JSON_THROW_ON_ERROR) }}">
        <div class="mb-3.5">
            <h1 class="font-serif text-[1.85rem] leading-tight tracking-[-.025em] text-admin-deep sm:text-[2.1rem]">Services Management</h1>
            <p class="mt-0.5 text-sm leading-5 text-admin-muted">Manage the Services overview page and the practice’s service listings.</p>
        </div>

        <div class="grid items-start gap-4 min-[1280px]:grid-cols-[minmax(0,62fr)_minmax(0,38fr)]">
            <div class="grid min-w-0 gap-4">
                <x-admin.card class="flex flex-wrap items-center gap-4 sm:flex-nowrap sm:px-4 sm:py-4">
                    <span class="admin-icon-tile size-13 rounded-2xl sm:size-16"><x-admin.icon name="layers" class="size-7 sm:size-9" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-serif text-2xl leading-tight tracking-[-.025em] text-admin-deep sm:text-[1.7rem]">Services Overview</h2>
                        <p class="mt-1 max-w-md text-sm leading-5 text-admin-muted">Edit the introduction, photographs, and listing details on the main Services page.</p>
                    </div>
                    <div class="flex w-full flex-wrap items-center justify-between gap-2 sm:w-auto sm:shrink-0 sm:flex-col sm:items-end">
                        <x-admin.status :tone="$published ? 'success' : 'neutral'" class="gap-1.5">
                            <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $published ? 'Published' : 'Public · CMS setup needed' }}
                        </x-admin.status>
                        <x-admin.button :href="route('admin.services.edit')" variant="outline" class="min-h-9 py-1.5"><x-admin.icon name="pencil" class="size-4" /> Edit Overview <x-admin.icon name="arrow" class="size-4" /></x-admin.button>
                    </div>
                </x-admin.card>

                <x-admin.card class="services-table-card sm:px-4 sm:py-3.5" aria-labelledby="individual-services-heading">
                    <div class="mb-3 flex flex-wrap items-start justify-between gap-3 px-0.5">
                        <div class="min-w-0">
                            <h2 id="individual-services-heading" class="font-serif text-[1.65rem] leading-tight tracking-[-.025em] text-admin-deep">Individual Services</h2>
                            <p class="mt-0.5 text-sm leading-5 text-admin-muted">Manage listing details, order, and service revisions.</p>
                        </div>
                        <div class="flex w-full flex-wrap items-stretch gap-2 sm:w-auto">
                            <label class="relative min-w-0 flex-1 sm:flex-none">
                                <span class="sr-only">Search services</span>
                                <x-admin.icon name="search" class="pointer-events-none absolute top-2.5 left-3 size-4 text-admin-muted" />
                                <input type="search" x-model="query" placeholder="Search services…" maxlength="80" class="homepage-control w-full pl-9 text-xs sm:w-44">
                            </label>
                            @if ($working)
                                <x-admin.button variant="outline" @click="beginOrdering()" class="min-h-9 px-2.5 py-1.5 text-xs min-[1280px]:hidden"><x-admin.icon name="sort" class="size-4" /> Reorder</x-admin.button>
                            @endif
                            <span aria-disabled="true" class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-admin-forest px-2.5 text-xs font-bold text-white/90">
                                <x-admin.icon name="plus" class="size-3.5" /> Add Service <span class="rounded-sm bg-white/20 px-1 py-0.5 text-[0.625rem]">Upcoming</span>
                            </span>
                        </div>
                    </div>

                    <div x-show="orderEditing || status === 'draft'" x-cloak x-ref="orderTools" tabindex="-1" class="mb-3 grid gap-2 rounded-lg border border-admin-line bg-admin-workspace px-3 py-2.5">
                        <p x-show="orderEditing" class="text-xs leading-5 text-admin-muted">Drag a handle or choose a display position. Save the order as a draft, then open the overview to review and publish.</p>
                        <p x-show="orderEditing && query.trim()" class="text-xs font-semibold text-admin-muted">Clear the search to reorder all services.</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-admin.status tone="pending" x-show="dirty || status === 'draft'" x-text="statusLabel"></x-admin.status>
                            <x-admin.button variant="outline" x-show="orderEditing" @click="mutate('draft')" x-bind:disabled="saving || !dirty" class="min-h-8 py-1.5">
                                <span x-text="saving ? 'Saving…' : 'Save Order Draft'"></span>
                            </x-admin.button>
                            <x-admin.button variant="outline" x-show="status === 'draft'" :href="route('admin.services.edit', ['section' => 'listing'])" class="min-h-8 py-1.5">Review Draft</x-admin.button>
                            <button type="button" x-show="orderEditing && !dirty" @click="orderEditing = false" class="cursor-pointer rounded-sm px-2 py-1 text-xs font-bold text-admin-forest hover:underline">Done</button>
                        </div>
                    </div>

                    <p x-ref="feedback" x-show="message" x-text="message" :data-tone="messageTone" tabindex="-1" role="status" class="homepage-feedback" x-cloak></p>
                    <p role="status" class="sr-only" x-text="orderMessage"></p>
                    <p role="status" class="sr-only" x-text="query.trim() ? filteredServices().length + ' matching services' : ''"></p>

                    <table class="services-table w-full text-left text-sm" aria-labelledby="individual-services-heading" x-show="filteredServices().length">
                        <thead class="bg-admin-workspace text-xs text-admin-ink">
                            <tr>
                                <th scope="col" colspan="2" class="px-2 py-2">Order</th>
                                <th scope="col" colspan="2" class="px-2 py-2">Service</th>
                                <th scope="col" class="px-2 py-2 whitespace-nowrap" title="Last published listing update">Last Updated</th>
                                <th scope="col" class="px-2 py-2">Status</th>
                                <th scope="col" class="px-2 py-2 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="slug in filteredServices()" :key="slug">
                                <tr
                                    class="services-table-row border-b border-admin-line/80 last:border-b-0"
                                    :data-service="slug"
                                    :class="{ 'bg-admin-mint/60': dragging === slug }"
                                    @dragover="if (dragging) $event.preventDefault()"
                                    @drop.prevent="dropService(slug)"
                                >
                                    <td class="services-grip-cell w-6 px-1 py-1 text-admin-muted">
                                        <span
                                            aria-hidden="true" :draggable="orderEditing && !query.trim() && !saving"
                                            :class="{ 'cursor-grab text-admin-forest': orderEditing && !query.trim() && !saving }"
                                            @dragstart="startDrag($event, slug)" @dragend="dragging = null"
                                            class="grid size-6 place-items-center"
                                        ><x-admin.icon name="grip" class="size-4 pointer-events-none" /></span>
                                    </td>
                                    <td class="services-order-cell w-14 px-1 py-1">
                                        <span x-show="!orderEditing" class="inline-flex min-h-7 min-w-8 items-center justify-center rounded-md border border-admin-line bg-admin-workspace/50 px-1 text-xs font-semibold" x-text="form.listing.order.indexOf(slug) + 1"></span>
                                        <select
                                            x-show="orderEditing" x-cloak class="homepage-control min-h-8 px-1 py-1 text-xs"
                                            :aria-label="'Display order for ' + cards[slug].name"
                                            :disabled="saving || Boolean(query.trim())"
                                            :value="form.listing.order.indexOf(slug) + 1"
                                            @change="moveService(slug, Number($event.target.value) - 1, cards[slug].name)"
                                        >
                                            @for ($position = 1; $position <= $total; $position++)
                                                <option value="{{ $position }}" :selected="form.listing.order.indexOf(slug) + 1 === {{ $position }}">{{ $position }}</option>
                                            @endfor
                                        </select>
                                    </td>
                                    <td class="services-photo-cell w-22 px-1.5 py-1">
                                        <img :src="cards[slug].thumbnail" alt="" class="aspect-[2.15] w-full rounded-md bg-admin-workspace object-cover">
                                    </td>
                                    <th scope="row" class="services-name-cell px-2 py-1 text-left">
                                        <span x-text="cards[slug].name" class="block text-[0.8125rem] leading-4 font-bold"></span>
                                        <span x-text="form.listing.metadata[slug].summary" class="mt-0.5 line-clamp-2 text-xs leading-[1.1] font-normal text-admin-muted"></span>
                                    </th>
                                    <td class="services-date-cell px-2 py-1">
                                        <p class="text-xs leading-4 text-admin-muted" x-text="cards[slug].date || 'No recorded edits'"></p>
                                        <p class="text-xs leading-4 text-admin-muted" x-show="cards[slug].actor" x-text="cards[slug].actor ? 'by ' + cards[slug].actor : ''"></p>
                                    </td>
                                    <td class="services-status-cell px-2 py-1">
                                        <span
                                            class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-[0.6875rem] leading-none font-semibold whitespace-nowrap"
                                            :class="hasServiceChanges(slug) ? 'bg-amber-50 text-amber-900' : (cards[slug].live ? 'bg-admin-mint text-admin-deep' : 'bg-admin-workspace text-admin-muted')"
                                        >
                                            <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
                                            <span x-text="hasServiceChanges(slug) ? (dirty ? 'Unsaved order' : 'Draft changes') : (cards[slug].live ? 'Published' : 'Unavailable')"></span>
                                        </span>
                                    </td>
                                    <td class="services-actions-cell px-1 py-1">
                                        <div class="flex justify-end gap-1.5">
                                            @if ($working)
                                                <a :href="cards[slug].metadataUrl" :aria-label="'Edit listing details for ' + cards[slug].name" title="Edit listing details" class="services-table-action">
                                                    <x-admin.icon name="pencil" class="size-4" />
                                                </a>
                                            @endif
                                            <details class="relative" @click.outside="if ($el.open) $el.open = false" @keydown.escape.stop="if ($el.open) { $el.open = false; $el.querySelector('summary').focus() }">
                                                <summary :id="'service-actions-' + slug" :aria-label="'Actions for ' + cards[slug].name" class="services-table-action list-none">
                                                    <x-admin.icon name="ellipsis" class="size-4" />
                                                </summary>
                                                <div class="absolute top-full right-0 z-20 mt-1 grid w-44 gap-1 rounded-xl border border-admin-line bg-white p-1.5 shadow-lg">
                                                    <a :href="cards[slug].url" target="_blank" rel="noopener noreferrer" class="flex min-h-9 items-center gap-1.5 rounded-lg px-2 text-xs font-semibold hover:bg-admin-mint"><x-admin.icon name="external" class="size-4" /> View public page</a>
                                                    <button type="button" @click="selectedService = slug; $refs.serviceRevision.showModal(); $el.closest('details').open = false" class="flex min-h-9 cursor-pointer items-center gap-1.5 rounded-lg px-2 text-left text-xs font-semibold hover:bg-admin-mint"><x-admin.icon name="history" class="size-4" /> Revision information</button>
                                                    <p class="border-t border-admin-line px-2 pt-2 pb-1 text-xs text-admin-muted">Full page editing is upcoming.</p>
                                                </div>
                                            </details>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <x-admin.empty-state title="No matching services" description="Try a different service name or a word from its summary." x-show="query.trim() && !filteredServices().length" x-cloak class="min-h-24" />
                </x-admin.card>
            </div>

            <div class="grid min-w-0 gap-4">
                <x-admin.card title="Quick Actions" class="services-side-card">
                    <div class="grid gap-1.5">
                        <a href="{{ route('admin.services.edit') }}" class="services-quick-action"><x-admin.icon name="pencil" /> <span class="flex-1">Edit Services Overview</span> <x-admin.icon name="arrow" class="size-4" /></a>
                        <span aria-disabled="true" class="services-quick-action"><x-admin.icon name="layers" /> <span class="flex-1">Add New Service</span> <span class="text-xs font-medium text-admin-muted">Upcoming</span></span>
                        @if ($working)
                            <button type="button" @click="beginOrdering()" class="services-quick-action"><x-admin.icon name="sort" /> <span class="flex-1">Reorder Services</span> <x-admin.icon name="arrow" class="size-4" /></button>
                        @else
                            <a href="{{ route('admin.services.edit') }}" class="services-quick-action"><x-admin.icon name="sort" /> <span class="flex-1">Initialize Services to Reorder</span> <x-admin.icon name="arrow" class="size-4" /></a>
                        @endif
                    </div>
                </x-admin.card>

                <x-admin.card class="services-side-card">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <h2 class="font-serif text-[1.6rem] leading-tight tracking-[-.025em] text-admin-deep">Website Preview</h2>
                            <p class="mt-0.5 text-xs leading-5 text-admin-muted">See the published Services page.</p>
                        </div>
                        <x-admin.button variant="outline" :href="route('services.index')" target="_blank" rel="noopener noreferrer" class="min-h-9 shrink-0 py-1.5">Open Website <x-admin.icon name="external" class="size-4" /></x-admin.button>
                    </div>

                    <div class="admin-preview services-preview relative isolate overflow-hidden rounded-xl border border-admin-line bg-admin-workspace" x-data="adminPreview" data-preview-width="1680">
                        <x-admin.loading label="Loading Services preview" class="absolute inset-0 z-10 bg-admin-workspace" x-show="loading" x-cloak />
                        <iframe
                            title="Read-only preview of the public Services page"
                            src="{{ route('admin.services.published-preview', absolute: false) }}"
                            sandbox="allow-same-origin" referrerpolicy="no-referrer" tabindex="-1" @load="loading = false"
                        ></iframe>
                    </div>
                </x-admin.card>

                <x-admin.card title="Content Status" class="services-side-card">
                    <div class="grid items-center gap-3 min-[430px]:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="services-progress grid size-[4.9rem] shrink-0 place-items-center rounded-full p-2" style="--completion: {{ $completion }}" role="img" aria-label="{{ $completion }} percent complete">
                                <span aria-hidden="true" class="grid size-full place-items-center rounded-full bg-white text-base font-bold text-admin-forest">{{ $completion }}%</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm leading-tight font-bold">{{ $publishedCount }} of {{ $total }} service pages live</p>
                                <p class="mt-1 text-xs leading-4 text-admin-muted">{{ $published ? 'Listing details managed in CMS' : 'Approved public content' }}</p>
                            </div>
                        </div>
                        <ul class="grid gap-2 border-t border-admin-line pt-3 min-[430px]:border-t-0 min-[430px]:border-l min-[430px]:pt-0 min-[430px]:pl-3">
                            @foreach ($checklist as [$label, $met, $state])
                                <li class="flex items-start gap-1.5 text-xs leading-4">
                                    <span @class(['mt-px grid size-3.5 shrink-0 place-items-center rounded-full', 'bg-admin-forest text-white' => $met, 'bg-admin-workspace text-admin-muted' => ! $met])>
                                        <x-admin.icon :name="$met ? 'check' : 'minus'" class="size-2.5!" />
                                    </span>
                                    <span class="font-semibold">{{ $label }}</span>
                                    <span class="text-admin-muted">{{ $state }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </x-admin.card>
            </div>
        </div>

        <dialog x-ref="serviceRevision" @close="document.getElementById('service-actions-' + selectedService)?.focus()" class="admin-modal m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-1.5rem)] max-w-md overflow-y-auto rounded-2xl border border-admin-line bg-white p-5 shadow-lg" aria-labelledby="service-revision-title">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="service-revision-title" class="font-serif text-2xl text-admin-deep">Revision Information</h2>
                <button type="button" aria-label="Close revision information" @click="$refs.serviceRevision.close()" class="grid size-9 cursor-pointer place-items-center rounded-lg hover:bg-admin-mint"><x-admin.icon name="close" /></button>
            </div>
            <template x-if="selectedService">
                <div class="grid gap-3 text-sm text-admin-muted">
                    <p class="font-bold text-admin-ink" x-text="cards[selectedService].name"></p>
                    <p x-show="cards[selectedService].date" x-text="'Last published listing change originated in revision ' + cards[selectedService].revision + ' on ' + cards[selectedService].date + ' by ' + cards[selectedService].actor + '.'"></p>
                    <p x-show="!cards[selectedService].date && cards[selectedService].revision" x-text="'The listing is published with the approved starting details. No prior listing edits are recorded.'"></p>
                    <p x-show="!cards[selectedService].revision">The public service page is available. The Services overview CMS has yet to be initialized.</p>
                    @if ($working)
                        <p>Listing changes are recorded in Services Overview revisions.</p>
                        <x-admin.button :href="route('admin.services.history')" variant="outline" class="w-fit">Services Overview History</x-admin.button>
                    @endif
                </div>
            </template>
        </dialog>
    </div>
@endsection
