@extends('admin.layout')

@section('title', 'Accepted Insurance Management')

@section('content')
    <x-admin.page-heading title="Accepted Insurance Management" description="Manage insurance providers displayed on the website." />
    <x-admin.card title="Accepted Insurance setup is pending" class="max-w-xl">
        <p class="text-sm leading-6 text-admin-muted">The automatic release initializes the approved provider collection.</p>
    </x-admin.card>
@endsection
