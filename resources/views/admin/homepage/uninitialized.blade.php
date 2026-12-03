@extends('admin.layout')

@section('title', 'Edit Homepage')

@section('content')
    <x-admin.page-heading title="Edit Homepage" description="Manage the content and sections that appear on your homepage." />
    <x-admin.card title="Initialize homepage content" class="max-w-xl">
        <p class="mb-3 text-sm leading-6 text-admin-muted">Run this command from the application directory to start the editor with the approved homepage content.</p>
        <code class="block break-all rounded-lg bg-admin-workspace p-3 text-sm">php artisan cms:initialize-homepage</code>
    </x-admin.card>
@endsection
