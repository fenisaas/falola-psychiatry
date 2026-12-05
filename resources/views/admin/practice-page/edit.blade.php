@extends('admin.cms.editor')

@section('editor-fields')
    @php
        $labels = [
            'heading' => 'Heading', 'text' => 'Text', 'primary_label' => 'Primary button text',
            'secondary_label' => 'Secondary button text', 'fallback_label' => 'Fallback button text',
            'insurance_heading' => 'Insurance heading', 'fees_heading' => 'Fees and payment heading',
            'title' => 'SEO page title', 'description' => 'Meta description',
        ];
    @endphp
    @foreach ($approvedFields as $key => $fields)
        <div x-show="section === '{{ $key }}'" x-cloak data-editor-section="{{ $key }}">
            @include('admin.cms.section-heading', ['section' => $key])

            @if ($practicePageSlug === 'telepsychiatry' && $key === 'hero')
                <p class="mb-3 rounded-lg bg-admin-mint p-3 text-xs leading-5 text-admin-deep">Patients must be physically located in Alabama at the time of a telepsychiatry appointment. The published page keeps the dedicated location notice.</p>
            @elseif ($practicePageSlug === 'patient-information' && in_array($key, ['confirmation', 'faq', 'portal'], true))
                <p class="mb-3 rounded-lg bg-admin-mint p-3 text-xs leading-5 text-admin-deep">Plan and fee verification guidance, the existing FAQ answers, and the Tebra portal destination are maintained outside these editable fields.</p>
            @elseif ($key === 'fees')
                <p class="mb-3 rounded-lg bg-amber-50 p-3 text-xs leading-5 text-amber-950">The displayed amounts were imported from the approved public page. Legacy scheduling and payment amounts conflict. Confirm the current amounts and terms with the practice before publishing changes.</p>
            @endif

            <div class="grid gap-3">
                @foreach ($fields as $field => $value)
                    @if (is_string($value))
                        <x-admin.homepage-field :section="$key" :$field :label="$labels[$field] ?? ucfirst($field)" :kind="in_array($field, ['text', 'description'], true) ? 'textarea' : 'text'" rows="3" :maxlength="match ($field) {'title' => 120, 'description' => 320, 'text' => 6000, default => 180}" required />
                    @elseif ($field === 'cards')
                        @foreach ($value as $index => $card)
                            <fieldset class="homepage-field-group">
                                <legend class="px-1 text-sm font-bold">Item {{ $index + 1 }}</legend>
                                <x-admin.homepage-field :section="$key" :field="'cards.'.$index.'.heading'" label="Heading" maxlength="180" required />
                                <x-admin.homepage-field :section="$key" :field="'cards.'.$index.'.text'" label="Text" kind="textarea" rows="3" required />
                            </fieldset>
                        @endforeach
                    @elseif (in_array($field, ['items', 'paragraphs', 'questions'], true))
                        @foreach ($value as $index => $item)
                            <x-admin.homepage-field :section="$key" :field="$field.'.'.$index" :label="match ($field) {'questions' => 'Question ', 'paragraphs' => 'Fee paragraph ', default => 'Checklist item '} . ($index + 1)" :kind="$field === 'questions' ? 'text' : 'textarea'" rows="3" required />
                        @endforeach
                    @endif
                @endforeach
                @if ($key === 'seo')
                    <label class="grid gap-1 text-sm font-bold">Canonical URL
                        <input readonly class="homepage-control bg-stone-50 text-admin-muted" value="{{ route($publicRoute) }}">
                    </label>
                @endif
            </div>
            @if (isset($fields['image']))
                <x-admin.cms-image :section="$key" :title="$key === 'hero' ? 'Hero Photograph' : 'Section Photograph'" description="Choose a photograph from the media library or upload a replacement. Position controls apply to this page." positionable :decorative="$key === 'appointment'" />
            @endif
            @if ($key === 'policies')
                @include('admin.practice-page.policies')
            @endif
        </div>
    @endforeach
@endsection
