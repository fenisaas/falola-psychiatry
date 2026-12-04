@extends('admin.cms.editor')

@section('editor-fields')
    <div x-show="section === 'introduction'" x-cloak data-editor-section="introduction">
        @include('admin.cms.section-heading', ['section' => 'introduction'])
        <div class="grid gap-3">
            <x-admin.homepage-field section="introduction" field="heading" label="Heading" maxlength="180" required />
            <x-admin.homepage-field section="introduction" field="description" label="Introductory Text" kind="textarea" rows="4" maxlength="1600" required />
        </div>

        <x-admin.cms-image section="introduction" title="Hero Image" description="This photograph appears beside the page introduction." positionable />

        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Buttons</h3>
            <x-admin.homepage-field section="introduction" field="primary_label" label="Appointment button text" maxlength="80" required hint="This button opens the practice’s appointment page." />
            <div class="homepage-field-pair">
                <x-admin.homepage-field section="introduction" field="secondary_label" label="Secondary button text" maxlength="80" required />
                <x-admin.homepage-field section="introduction" field="secondary_route" label="Destination" kind="select" :choices="$destinations" />
            </div>
        </div>
    </div>

    <div x-show="section === 'biography'" x-cloak data-editor-section="biography">
        @include('admin.cms.section-heading', ['section' => 'biography'])
        <x-admin.homepage-field section="biography" field="heading" label="Heading" maxlength="180" required />
        <x-admin.cms-image section="biography" title="Professional Portrait" description="This portrait is displayed at its natural aspect ratio." />
        <x-admin.about-list
            section="biography" field="paragraphs" title="Biography Paragraphs" item-label="Paragraph"
            :fields="['text' => ['Paragraph text', 'textarea', 2000], 'style' => ['Formatting', 'select', $paragraphStyles]]"
            :blank="['text' => '', 'style' => 'plain']" :limit="$limits['paragraphs']"
        />
    </div>

    <div x-show="section === 'education'" x-cloak data-editor-section="education">
        @include('admin.cms.section-heading', ['section' => 'education'])
        <x-admin.homepage-field section="education" field="heading" label="Heading" maxlength="180" required />
        <x-admin.about-list
            section="education" field="entries" title="Education and Training Entries" item-label="Entry"
            :fields="['title' => ['Qualification or training', 'text', 160], 'institution' => ['Institution', 'text', 220], 'dates' => ['Dates', 'text', 120]]"
            :blank="['title' => '', 'institution' => '', 'dates' => '']" :limit="$limits['education']"
        />
    </div>

    @foreach (['clinical', 'research'] as $textSection)
        <div x-show="section === '{{ $textSection }}'" x-cloak data-editor-section="{{ $textSection }}">
            @include('admin.cms.section-heading', ['section' => $textSection])
            <div class="grid gap-3">
                <x-admin.homepage-field :section="$textSection" field="heading" label="Heading" maxlength="180" required />
                <x-admin.homepage-field :section="$textSection" field="description" label="Description" kind="textarea" rows="7" maxlength="1600" required />
            </div>
        </div>
    @endforeach

    <div x-show="section === 'publications'" x-cloak data-editor-section="publications">
        @include('admin.cms.section-heading', ['section' => 'publications'])
        <div class="grid gap-3">
            <x-admin.homepage-field section="publications" field="heading" label="Heading" maxlength="180" required />
            <x-admin.homepage-field section="publications" field="description" label="Introductory Text" kind="textarea" rows="4" maxlength="1600" required />
        </div>
        <x-admin.about-list
            section="publications" field="links" title="Publication Links" item-label="Link"
            :fields="['label' => ['Link title', 'text', 150], 'url' => ['HTTPS address', 'url', 2048], 'style' => ['Appearance', 'select', $linkStyles]]"
            :blank="['label' => '', 'url' => '', 'style' => 'text']" :limit="$limits['links']"
        />
    </div>

    <div x-show="section === 'recognition'" x-cloak data-editor-section="recognition">
        @include('admin.cms.section-heading', ['section' => 'recognition'])
        <x-admin.homepage-field section="recognition" field="heading" label="Heading" maxlength="180" required />
        <x-admin.about-list
            section="recognition" field="paragraphs" title="Recognition and Achievements" item-label="Paragraph"
            :fields="['text' => ['Paragraph text', 'textarea', 2000]]"
            :blank="['text' => '']" :limit="$limits['paragraphs']"
        />
        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Appointments Accordion</h3>
            <x-admin.homepage-field section="recognition" field="accordion_visible" label="Show appointments accordion" kind="toggle" />
            <x-admin.homepage-field section="recognition" field="accordion_title" label="Accordion title" maxlength="120" />
        </div>
        <x-admin.about-list
            section="recognition" field="appointments" title="Professional Appointment Entries" item-label="Appointment"
            :fields="['role' => ['Role', 'text', 180], 'organization' => ['Organization', 'text', 220], 'dates' => ['Dates', 'text', 120]]"
            :blank="['role' => '', 'organization' => '', 'dates' => '']" :limit="$limits['appointments']"
        />
    </div>

    <div x-show="section === 'appointment'" x-cloak data-editor-section="appointment">
        @include('admin.cms.section-heading', ['section' => 'appointment'])
        <div class="grid gap-3">
            <x-admin.homepage-field section="appointment" field="visible" label="Show appointment section" kind="toggle" />
            <x-admin.homepage-field section="appointment" field="heading" label="Heading" maxlength="180" />
            <x-admin.homepage-field section="appointment" field="description" label="Description" kind="textarea" rows="4" maxlength="1600" />
        </div>
        <x-admin.cms-image section="appointment" title="Background Image" description="The office photograph is decorative and appears behind the appointment text." positionable decorative />
        <div class="homepage-field-group">
            <h3 class="text-sm font-bold">Buttons</h3>
            <x-admin.homepage-field section="appointment" field="primary_label" label="Appointment button text" maxlength="80" hint="This button opens the practice’s appointment page." />
            <x-admin.homepage-field section="appointment" field="secondary_label" label="Contact button text" maxlength="80" hint="This button opens the Contact page." />
        </div>
    </div>
@endsection
