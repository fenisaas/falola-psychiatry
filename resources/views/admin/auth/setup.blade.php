@extends('admin.layout')

@section('title', 'Set up two-factor authentication')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Profile', 'href' => route('admin.profile')], ['label' => 'Two-factor setup']]" />
    <x-admin.page-heading title="Set up two-factor authentication" />
    <x-admin.card class="max-w-xl">
        <ol class="mb-5 grid list-decimal gap-3 pl-5 text-sm leading-6 text-admin-muted">
            <li>Add a time-based account in your authenticator app and enter this setup key.</li>
            <li class="rounded-lg bg-admin-workspace p-3 font-mono text-sm font-semibold break-all text-admin-deep marker:font-sans">{{ $secret }}</li>
            <li>Enter the six-digit code shown in the app to finish setup.</li>
        </ol>
        <form class="grid gap-4" method="POST" action="{{ route('admin.two-factor.confirm') }}">
            @csrf
            <x-admin.field name="code" label="Authenticator code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required />
            <div class="flex flex-wrap gap-2">
                <x-admin.button type="submit">Enable two-factor authentication</x-admin.button>
                <x-admin.button variant="outline" :href="route('admin.profile')">Cancel</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
