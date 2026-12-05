@extends('admin.layout')

@section('title', 'Testimonials Management')

@section('content')
    <x-admin.page-heading title="Testimonials Management" description="Manage patient testimonials shown on the homepage." />
    <x-admin.card title="Testimonials setup is pending" class="max-w-xl">
        <p class="text-sm leading-6 text-admin-muted">The automatic release initializes the approved testimonial collection.</p>
    </x-admin.card>
@endsection
