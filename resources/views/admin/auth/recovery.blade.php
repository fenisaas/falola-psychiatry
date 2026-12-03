@extends('admin.layout')

@section('title', 'Recovery codes')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Profile', 'href' => route('admin.profile')], ['label' => 'Recovery codes']]" />
    <x-admin.page-heading title="Save your recovery codes" />
    <x-admin.card class="max-w-xl">
        <x-admin.alert tone="success">Two-factor authentication is enabled.</x-admin.alert>
        <p class="my-4 text-sm leading-6 text-admin-muted">Save these codes in a secure location. Each code works once if you lose access to your authenticator. This is the only time the codes are shown.</p>
        <ul class="mb-5 grid gap-2 rounded-lg bg-admin-workspace p-4 font-mono text-sm text-admin-deep sm:grid-cols-2">
            @foreach ($recoveryCodes as $code)
                <li>{{ $code }}</li>
            @endforeach
        </ul>
        <x-admin.button :href="route('admin.profile')">Back to profile</x-admin.button>
    </x-admin.card>
@endsection
