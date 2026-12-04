@extends('admin.layout')

@section('title', 'Edit '.$pageTitle)

@section('content')
    @php($contentName = match ($editor) {'homepage' => 'homepage', 'about' => 'About page', default => 'Services overview'})
    <x-admin.page-heading :title="'Edit '.$pageTitle" :description="$editorSummary" />
    <x-admin.card :title="'Initialize '.$contentName.' content'" class="max-w-xl">
        <p class="mb-3 text-sm leading-6 text-admin-muted">Run this command from the application directory to start the editor with the approved {{ $contentName }} content.</p>
        <code class="block break-all rounded-lg bg-admin-workspace p-3 text-sm">php artisan cms:initialize-{{ $editor }}</code>
    </x-admin.card>
@endsection
