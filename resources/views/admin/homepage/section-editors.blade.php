<div x-show="section === 'insurance'" x-cloak data-editor-section="insurance">
    @include('admin.cms.section-heading', ['section' => 'insurance'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="insurance" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="insurance" field="description" label="Description" kind="textarea" rows="3" maxlength="1200" required />
        <x-admin.homepage-field section="insurance" field="disclaimer" label="Insurance disclaimer" kind="textarea" rows="4" maxlength="1200" hint="Keep the approved verification notice in this field." required />
        <x-admin.homepage-field section="insurance" field="visible" label="Show insurance section" kind="toggle" />
    </div>
    <div class="homepage-field-group">
        <h3 class="text-sm font-bold">Current providers <span class="ml-1 text-xs font-medium text-admin-muted">Read only</span></h3>
        <ul class="grid grid-cols-2 gap-2">
            <x-admin.button variant="outline" :href="route('admin.insurance.index')" class="w-fit">Manage Insurance Providers</x-admin.button>
            @if ($hasLegacyInsuranceDraft)
                <p class="rounded-lg bg-amber-50 p-2.5 text-xs leading-5 text-amber-950">This draft contains provider entries from an earlier Homepage revision. Review the preserved revision history and transfer approved changes through Accepted Insurance Management.</p>
            @endif
        </ul>
    </div>
</div>

<div x-show="section === 'introduction'" x-cloak data-editor-section="introduction">
    @include('admin.cms.section-heading', ['section' => 'introduction'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="introduction" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="introduction" field="description" label="Professional introduction" kind="textarea" rows="5" maxlength="1200" required />
        <div class="homepage-field-pair">
            <x-admin.homepage-field section="introduction" field="button_label" label="Button text" maxlength="80" />
            <x-admin.homepage-field section="introduction" field="button_route" label="Button destination" kind="select" :choices="$destinations" />
        </div>
    </div>
    <div class="homepage-field-group"><x-admin.homepage-image section="introduction" label="Profile photograph" /></div>
</div>

<div x-show="section === 'services'" x-cloak data-editor-section="services">
    @include('admin.cms.section-heading', ['section' => 'services'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="services" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="services" field="description" label="Description" kind="textarea" rows="3" maxlength="1200" required />
        <x-admin.homepage-field section="services" field="visible" label="Show services section" kind="toggle" />
    </div>
    <div class="homepage-field-group">
        <h3 class="text-sm font-bold">Existing service cards <span class="ml-1 text-xs font-medium text-admin-muted">Read only</span></h3>
        <ul class="grid grid-cols-2 gap-2.5">
            @foreach ($services as $service)
                <li class="overflow-hidden rounded-lg border border-admin-line bg-white">
                    <img src="{{ asset('images/home/'.$service['image']) }}" alt="{{ $service['alt'] }}" loading="lazy" class="aspect-[2/1] w-full object-cover">
                    <p class="px-2.5 py-2 text-xs font-bold">{{ $service['name'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</div>

<div x-show="section === 'telepsychiatry'" x-cloak data-editor-section="telepsychiatry">
    @include('admin.cms.section-heading', ['section' => 'telepsychiatry'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="telepsychiatry" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="telepsychiatry" field="description" label="Description" kind="textarea" rows="4" maxlength="1200" required />
        <div class="homepage-field-pair">
            <x-admin.homepage-field section="telepsychiatry" field="button_label" label="Button text" maxlength="80" />
            <x-admin.homepage-field section="telepsychiatry" field="button_route" label="Button destination" kind="select" :choices="$destinations" />
        </div>
        <x-admin.homepage-field section="telepsychiatry" field="visible" label="Show telepsychiatry section" kind="toggle" />
    </div>
    <div class="homepage-field-group"><x-admin.homepage-image section="telepsychiatry" label="Section photograph" /></div>
</div>

<div x-show="section === 'testimonials'" x-cloak data-editor-section="testimonials">
    @include('admin.cms.section-heading', ['section' => 'testimonials'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="testimonials" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="testimonials" field="visible" label="Show testimonials section" kind="toggle" />
        <x-admin.homepage-field section="testimonials" field="autoplay" label="Rotate testimonials automatically" kind="toggle" />
        <x-admin.homepage-field section="testimonials" field="interval" label="Rotation interval" kind="number" min="3000" max="15000" step="500" hint="Enter 3,000–15,000 milliseconds in 500 ms increments." />
    </div>
    <div class="homepage-field-group">
        <p class="text-xs leading-5 text-admin-muted">Manage quotes, attribution, ordering and publication in the testimonial collection.</p>
        @if ($hasLegacyTestimonialDraft)
            <p class="rounded-lg bg-amber-50 p-2.5 text-xs leading-5 text-amber-950">This Homepage draft contains testimonial entries from an earlier version. The original revision is preserved in history. Review it and transfer any approved changes through Testimonials Management.</p>
        @endif
        <x-admin.button variant="outline" :href="route('admin.testimonials.index')" class="w-fit">Manage Testimonials</x-admin.button>
    </div>
</div>

<div x-show="section === 'office'" x-cloak data-editor-section="office">
    @include('admin.cms.section-heading', ['section' => 'office'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="office" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="office" field="description" label="Supporting text" kind="textarea" rows="3" maxlength="1200" />
        <x-admin.homepage-field section="office" field="button_label" label="Directions button text" maxlength="80" />
        <x-admin.homepage-field section="office" field="visible" label="Show office location" kind="toggle" />
    </div>
    <div class="homepage-field-group"><x-admin.homepage-image section="office" label="Office building photograph" /></div>
    <div class="homepage-field-group">
        <h3 class="text-sm font-bold">Practice location <span class="ml-1 text-xs font-medium text-admin-muted">Read only</span></h3>
        <p class="text-sm leading-6 text-admin-muted">{{ $publishedContactDetails['address']['full'] ?? 'Temporarily unavailable' }}</p>
        <div class="flex flex-wrap gap-3 text-xs font-semibold">
            <a href="{{ route('admin.contact-information.edit', ['section' => 'map']) }}" class="text-admin-forest underline underline-offset-4">Manage map and directions</a>
        </div>
    </div>
</div>

<div x-show="section === 'appointment'" x-cloak data-editor-section="appointment">
    @include('admin.cms.section-heading', ['section' => 'appointment'])
    <div class="grid gap-3">
        <x-admin.homepage-field section="appointment" field="visible" label="Show appointment banner" kind="toggle" />
        <x-admin.homepage-field section="appointment" field="heading" label="Section heading" maxlength="150" required />
        <x-admin.homepage-field section="appointment" field="description" label="Description" kind="textarea" rows="3" maxlength="1200" required />
        <x-admin.homepage-field section="appointment" field="primary_label" label="Appointment button text" maxlength="80" :hint="'Links to '.route('appointments', absolute: false)" />
        <x-admin.homepage-field section="appointment" field="secondary_visible" label="Show contact button" kind="toggle" />
        <div x-show="form.appointment.secondary_visible">
            <x-admin.homepage-field section="appointment" field="secondary_label" label="Contact button text" maxlength="80" :hint="'Links to '.route('contact', absolute: false)" />
        </div>
    </div>
    <div class="homepage-field-group"><x-admin.homepage-image section="appointment" label="Background photograph" /></div>
</div>
