@extends('admin.layout')

@section('title', 'Edit '.$pageTitle)

@section('content')
    @if (in_array($editor, ['service', 'practice-page'], true))
        <x-admin.page-heading :title="$editor === 'service' ? 'Edit Service' : 'Edit '.$pageTitle" :description="$pageTitle" />
        <x-admin.card title="CMS setup is pending" class="max-w-xl">
            <p class="mb-3 text-sm leading-6 text-admin-muted">The automatic release initializes the approved page content. The live page remains available while setup is pending.</p>
            <x-admin.button variant="outline" :href="route('admin.dashboard')">Back to Dashboard</x-admin.button>
        </x-admin.card>
    @else
    @php($contentName = match ($editor) {'homepage' => 'homepage', 'about' => 'About page', default => 'Services overview'})
    <x-admin.page-heading :title="'Edit '.$pageTitle" :description="$editorSummary" />
    <x-admin.card :title="'Initialize '.$contentName.' content'" class="max-w-xl">
        <p class="mb-3 text-sm leading-6 text-admin-muted">Run this command from the application directory to start the editor with the approved {{ $contentName }} content.</p>
        <code class="block break-all rounded-lg bg-admin-workspace p-3 text-sm">php artisan cms:initialize-{{ $editor }}</code>
    </x-admin.card>
    @endif
@endsection
